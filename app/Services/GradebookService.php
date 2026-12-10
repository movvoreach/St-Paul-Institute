<?php

namespace App\Services;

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
use Illuminate\Support\Facades\DB;

/**
 * The course gradebook (homework, quizzes, attendance → overall % and letter).
 * Shared by the Scores page and "finalize results" so both always agree.
 */
class GradebookService
{
    /** One row per enrolled student: homework %, quiz %, attendance %, overall %. */
    /** @return array{0: \Illuminate\Support\Collection, 1: array} rows (one per enrolled student) and a summary */
    public function forCourse(Course $course): array
    {
        $students = Student::whereIn('student_id', Enrollment::where('course_id', $course->course_id)->pluck('student_id'))
            ->orderBy('first_name_latin')->orderBy('first_name')->get();
        $users = User::whereIn('email', $students->pluck('email')->filter())->pluck('id', 'email');
        $enrollments = Enrollment::where('course_id', $course->course_id)->orderBy('enrollment_id')->get()->keyBy('student_id');

        $homeworks = Homework::where('course_id', $course->course_id)->get(['id', 'max_points']);
        $maxPoints = $homeworks->pluck('max_points', 'id');
        $subs = HomeworkSubmission::whereIn('homework_id', $homeworks->pluck('id'))->get()->groupBy('user_id');

        $quizIds = Quiz::where('course_id', $course->course_id)->pluck('id');
        $best = QuizAttempt::whereIn('quiz_id', $quizIds)
            ->select('user_id', 'quiz_id', DB::raw('max(percent) as best'))->groupBy('user_id', 'quiz_id')->get()->groupBy('user_id');

        $attendance = Attendance::where('course_id', $course->course_id)
            ->select('student_id', DB::raw("sum(case when status in ('present','late') then 1 else 0 end) as attended"), DB::raw('count(*) as total'))
            ->groupBy('student_id')->get()->keyBy('student_id');

        $rows = $students->map(function (Student $s) use ($users, $subs, $maxPoints, $best, $attendance, $homeworks, $quizIds, $enrollments) {
            $enrollment = $enrollments[$s->student_id] ?? null;
            $userId = $users[$s->email] ?? null;
            $mySubs = $userId ? ($subs[$userId] ?? collect()) : collect();
            $graded = $mySubs->where('status', 'graded')->filter(fn ($x) => ($maxPoints[$x->homework_id] ?? 0) > 0);
            $hw = $graded->count() ? (int) round($graded->avg(fn ($x) => $x->grade / $maxPoints[$x->homework_id] * 100)) : null;
            $myBest = $userId ? ($best[$userId] ?? collect()) : collect();
            $quiz = $myBest->count() ? (int) round($myBest->avg('best')) : null;
            $att = $attendance[$s->student_id] ?? null;
            $attRate = $att && $att->total ? (int) round($att->attended / $att->total * 100) : null;

            // Overall: homework 40%, quizzes 40%, attendance 20% — re-weighted over the parts that exist.
            $overall = GradingPolicy::overall($hw, $quiz, $attRate);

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
                'letter' => GradingPolicy::letter($overall),
                'enrollment_id' => $enrollment?->enrollment_id,
                'enrollment_status' => $enrollment?->status,
                'finalized' => (bool) $enrollment?->isFinalized(),
                'final_score' => $enrollment?->final_score,
                'final_letter' => $enrollment?->final_letter,
            ];
        });

        $withScore = $rows->whereNotNull('overall');

        return [$rows, [
            'students' => $rows->count(),
            'avg' => $withScore->count() ? (int) round($withScore->avg('overall')) : null,
            'pass' => $withScore->where('overall', '>=', GradingPolicy::PASS_MARK)->count(),
            'graded_students' => $withScore->count(),
            'homeworks' => $homeworks->count(),
            'quizzes' => $quizIds->count(),
            'to_grade' => 0,
            'finalized' => $rows->where('finalized', true)->count(),
        ]];
    }
}
