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
use App\Support\GradingPolicy;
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
            'canFinalize' => $course && $request->user()->hasPermission('grades.finalize') && $this->canManageCourse($request->user(), $course->course_id),
        ]);
    }

    /** Save the official results of a course (students without any score are skipped). */
    public function finalize(Request $request, Course $course)
    {
        abort_unless($this->canManageCourse($request->user(), $course->course_id), 403, 'This is not one of your classes.');
        $r = app(\App\Services\ResultService::class)->finalizeCourse($course, $request->user());

        return redirect()->route('scores.index', ['course_id' => $course->course_id])->with('success',
            __('បានរក្សាទុកលទ្ធផល :finalized នាក់', ['finalized' => $r['finalized']])
            .($r['already'] ? __(' · រក្សាទុករួចហើយ :already', ['already' => $r['already']]) : '')
            .($r['skipped'] ? __(' · គ្មានពិន្ទុ (រំលង) :skipped', ['skipped' => $r['skipped']]) : '').__('។'));
    }

    /** Remove one saved result so it can be corrected and finalized again. */
    public function reopen(Request $request, Enrollment $enrollment)
    {
        abort_unless($this->canManageCourse($request->user(), $enrollment->course_id), 403, 'This is not one of your classes.');
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        app(\App\Services\ResultService::class)->reopen($enrollment, $request->user(), $data['reason']);

        return redirect()->route('scores.index', ['course_id' => $enrollment->course_id])->with('success', __('បានបើកលទ្ធផលវិញ។'));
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
            ->with('success', __('បានដាក់ពិន្ទុ :grade/:max_points ✓', ['grade' => $data['grade'], 'max_points' => $submission->homework->max_points]));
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
        return app(\App\Services\GradebookService::class)->forCourse($course);
    }
}
