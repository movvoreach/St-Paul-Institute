<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Web admin: gradebook per course (homework, quizzes, attendance → overall)
 * and a queue of homework waiting for a grade.
 * Viewing needs `grades.view`; grading needs `grades.update` + a course the user manages.
 */
class ScoreController extends Controller
{
    use ScopesCourseAccess;

    public function index(Request $request)
    {
        $request->validate(['course_id' => ['nullable', 'integer'], 'tab' => ['nullable', 'in:gradebook,grading']]);
        $courses = $this->visibleCourses($request);
        // Default: the course with the most homework waiting for a grade (else the first one).
        $busiest = HomeworkSubmission::join('homeworks', 'homeworks.id', '=', 'homework_submissions.homework_id')
            ->whereIn('homeworks.course_id', $courses->pluck('course_id'))
            ->where('homework_submissions.status', '!=', 'graded')
            ->select('homeworks.course_id', DB::raw('count(*) as n'))->groupBy('homeworks.course_id')->orderByDesc('n')->value('course_id');
        $course = $courses->firstWhere('course_id', $request->integer('course_id'))
            ?? $courses->firstWhere('course_id', $busiest)
            ?? $courses->first();
        $tab = $request->input('tab', 'gradebook');

        $rows = collect();
        $queue = collect();
        $summary = ['students' => 0, 'avg' => null, 'pass' => 0, 'to_grade' => 0, 'homeworks' => 0, 'quizzes' => 0];
        if ($course) {
            [$rows, $summary] = $this->gradebook($course);
            $queue = HomeworkSubmission::with(['homework', 'user'])
                ->whereHas('homework', fn ($q) => $q->where('course_id', $course->course_id))
                ->where('status', '!=', 'graded')
                ->orderBy('submitted_at')
                ->get();
            $summary['to_grade'] = $queue->count();
        }

        return view('scores.index', [
            'courses' => $courses,
            'course' => $course,
            'tab' => $tab,
            'rows' => $rows,
            'queue' => $queue,
            'summary' => $summary,
            'canGrade' => $course && $request->user()->hasPermission('grades.update') && $this->canManageCourse($request->user(), $course->course_id),
        ]);
    }

    public function grade(Request $request, HomeworkSubmission $submission)
    {
        $submission->load('homework');
        abort_unless($this->canManageCourse($request->user(), $submission->homework->course_id), 403, 'This is not one of your classes.');
        $data = $request->validate([
            'grade' => ['required', 'integer', 'min:0', 'max:'.$submission->homework->max_points],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        $submission->update($data + ['status' => 'graded', 'graded_at' => now()]);

        return redirect()->route('scores.index', ['course_id' => $submission->homework->course_id, 'tab' => 'grading'])
            ->with('success', "បានដាក់ពិន្ទុ {$data['grade']}/{$submission->homework->max_points} ✓");
    }

    // ---------------------------------------------------------------------

    private function visibleCourses(Request $request): Collection
    {
        $ids = $this->isStaff($request->user()) ? $this->managedCourseIds($request->user()) : null;

        return Course::query()
            ->whereIn('course_id', Enrollment::select('course_id'))
            ->when($ids !== null, fn ($q) => $q->whereIn('course_id', $ids))
            ->orderBy('course_code')
            ->get(['course_id', 'course_code', 'course_name']);
    }

    /** One row per enrolled student: homework %, quiz %, attendance %, overall %. */
    private function gradebook(Course $course): array
    {
        $students = Student::whereIn('student_id', Enrollment::where('course_id', $course->course_id)->pluck('student_id'))
            ->orderBy('first_name_latin')->orderBy('first_name')->get();
        $users = User::whereIn('email', $students->pluck('email')->filter())->pluck('id', 'email');

        $homeworks = Homework::where('course_id', $course->course_id)->get(['id', 'max_points']);
        $maxPoints = $homeworks->pluck('max_points', 'id');
        $subs = HomeworkSubmission::whereIn('homework_id', $homeworks->pluck('id'))->get()->groupBy('user_id');

        $quizIds = Quiz::where('course_id', $course->course_id)->pluck('id');
        $best = QuizAttempt::whereIn('quiz_id', $quizIds)
            ->select('user_id', 'quiz_id', DB::raw('max(percent) as best'))->groupBy('user_id', 'quiz_id')->get()->groupBy('user_id');

        $attendance = Attendance::where('course_id', $course->course_id)
            ->select('student_id', DB::raw("sum(case when status in ('present','late') then 1 else 0 end) as attended"), DB::raw('count(*) as total'))
            ->groupBy('student_id')->get()->keyBy('student_id');

        $rows = $students->map(function (Student $s) use ($users, $subs, $maxPoints, $best, $attendance, $homeworks, $quizIds) {
            $userId = $users[$s->email] ?? null;
            $mySubs = $userId ? ($subs[$userId] ?? collect()) : collect();
            $graded = $mySubs->where('status', 'graded')->filter(fn ($x) => ($maxPoints[$x->homework_id] ?? 0) > 0);
            $hw = $graded->count() ? (int) round($graded->avg(fn ($x) => $x->grade / $maxPoints[$x->homework_id] * 100)) : null;
            $myBest = $userId ? ($best[$userId] ?? collect()) : collect();
            $quiz = $myBest->count() ? (int) round($myBest->avg('best')) : null;
            $att = $attendance[$s->student_id] ?? null;
            $attRate = $att && $att->total ? (int) round($att->attended / $att->total * 100) : null;

            // Overall: homework 40%, quizzes 40%, attendance 20% — re-weighted over the parts that exist.
            $parts = array_filter(['hw' => [$hw, 0.4], 'quiz' => [$quiz, 0.4], 'att' => [$attRate, 0.2]], fn ($p) => $p[0] !== null);
            $weight = array_sum(array_column($parts, 1));
            $overall = $weight ? (int) round(array_sum(array_map(fn ($p) => $p[0] * $p[1], $parts)) / $weight) : null;

            return [
                'id' => $s->student_id,
                'code' => $s->student_code,
                'name' => trim(($s->first_name_latin ?? '').' '.($s->last_name_latin ?? '')) ?: trim($s->first_name.' '.$s->last_name),
                'name_kh' => trim($s->first_name.' '.$s->last_name),
                'homework' => $hw,
                'homework_done' => $mySubs->count(),
                'homework_total' => $homeworks->count(),
                'quiz' => $quiz,
                'quiz_done' => $myBest->count(),
                'quiz_total' => $quizIds->count(),
                'attendance' => $attRate,
                'overall' => $overall,
                'letter' => $overall === null ? null : ($overall >= 85 ? 'A' : ($overall >= 70 ? 'B' : ($overall >= 55 ? 'C' : ($overall >= 50 ? 'D' : 'F')))),
            ];
        });

        $withScore = $rows->whereNotNull('overall');

        return [$rows, [
            'students' => $rows->count(),
            'avg' => $withScore->count() ? (int) round($withScore->avg('overall')) : null,
            'pass' => $withScore->where('overall', '>=', 50)->count(),
            'graded_students' => $withScore->count(),
            'homeworks' => $homeworks->count(),
            'quizzes' => $quizIds->count(),
            'to_grade' => 0,
        ]];
    }
}
