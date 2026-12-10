<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The teacher's own workspace on the dashboard: their courses with today's roll-call state,
 * work waiting to be graded, students at risk from low attendance, and upcoming deadlines.
 * Read-only; everything is limited to the given course ids.
 */
class TeacherDashboardService
{
    /** Below this attendance rate (with at least MIN_SESSIONS recorded) a student is flagged. */
    public const AT_RISK_RATE = 75;

    public const MIN_SESSIONS = 3;

    public function build(Collection $courseIds): array
    {
        $today = now()->toDateString();
        $courses = Course::whereIn('course_id', $courseIds)->whereNull('archived_at')
            ->withCount(['enrollments as students_count' => fn ($q) => $q->where('status', '!=', 'dropped')])
            ->orderBy('course_code')->get(['course_id', 'course_code', 'course_name', 'approval_status']);

        $homeworks = Homework::whereIn('course_id', $courseIds)->get(['id', 'course_id', 'title', 'due_at', 'max_points']);
        $waiting = HomeworkSubmission::whereIn('homework_id', $homeworks->pluck('id'))->where('status', 'submitted');
        $waitingByCourse = (clone $waiting)->join('homeworks', 'homeworks.id', '=', 'homework_submissions.homework_id')
            ->toBase()->selectRaw('homeworks.course_id, count(*) as n')->groupBy('homeworks.course_id')->pluck('n', 'course_id');

        $takenToday = Attendance::whereIn('course_id', $courseIds)->whereDate('attended_on', $today)->distinct()->pluck('course_id')->flip();
        $rates = Attendance::whereIn('course_id', $courseIds)->toBase()
            ->selectRaw("course_id, count(*) as recorded, sum(case when status in ('present','late') then 1 else 0 end) as attended")
            ->groupBy('course_id')->get()->keyBy('course_id');

        $courseCards = $courses->map(fn (Course $c) => [
            'course' => $c,
            'students' => (int) $c->students_count,
            'to_grade' => (int) ($waitingByCourse[$c->course_id] ?? 0),
            'taken_today' => isset($takenToday[$c->course_id]),
            'attendance_rate' => ($r = $rates[$c->course_id] ?? null) && $r->recorded ? (int) round($r->attended / $r->recorded * 100) : null,
        ]);

        // Oldest first: the work that has waited the longest comes first.
        $queue = (clone $waiting)->with(['homework:id,course_id,title,max_points', 'homework.course:course_id,course_code'])
            ->orderBy('submitted_at')->orderBy('id')->limit(8)->get();
        $users = User::whereIn('id', $queue->pluck('user_id'))->get(['id', 'name', 'email']);
        $queue = $queue->map(fn ($s) => [
            'submission' => $s,
            'student' => $users->firstWhere('id', $s->user_id)?->name ?? 'Student #'.$s->user_id,
            'url' => route('scores.index', ['course_id' => $s->homework?->course_id, 'tab' => 'grading']),
        ]);

        return [
            'courses' => $courseCards,
            'queue' => $queue,
            'queue_total' => (clone $waiting)->count(),
            'not_taken_today' => $courseCards->where('taken_today', false)->where('students', '>', 0)->count(),
            'at_risk' => $this->atRisk($courseIds),
            'deadlines' => $this->deadlines($courseIds, $homeworks),
        ];
    }

    /** Students whose attendance in one of these courses is below the threshold. */
    private function atRisk(Collection $courseIds): Collection
    {
        $active = Enrollment::whereIn('course_id', $courseIds)->where('status', 'studying')->get(['student_id', 'course_id'])
            ->map(fn ($e) => $e->course_id.'-'.$e->student_id)->flip();

        $rows = Attendance::whereIn('course_id', $courseIds)->toBase()
            ->selectRaw("course_id, student_id, count(*) as recorded, sum(case when status in ('present','late') then 1 else 0 end) as attended")
            ->groupBy('course_id', 'student_id')->havingRaw('count(*) >= ?', [self::MIN_SESSIONS])->get()
            ->filter(fn ($r) => isset($active[$r->course_id.'-'.$r->student_id]))
            ->each(function ($r) {
                $r->rate = (int) round($r->attended / $r->recorded * 100);
            })
            ->filter(fn ($r) => $r->rate < self::AT_RISK_RATE)
            ->sortBy('rate')->take(8)->values();

        $students = Student::whereIn('student_id', $rows->pluck('student_id'))->get(['student_id', 'student_code', 'first_name', 'last_name', 'first_name_latin', 'last_name_latin'])->keyBy('student_id');
        $codes = Course::whereIn('course_id', $rows->pluck('course_id'))->pluck('course_code', 'course_id');

        return $rows->map(fn ($r) => [
            'student' => $students[$r->student_id] ?? null,
            'course_code' => $codes[$r->course_id] ?? '',
            'course_id' => $r->course_id,
            'rate' => $r->rate,
            'recorded' => (int) $r->recorded,
        ]);
    }

    /** Homework and quizzes due in the next 7 days. */
    private function deadlines(Collection $courseIds, Collection $homeworks): Collection
    {
        $until = now()->addDays(7);
        $codes = Course::whereIn('course_id', $courseIds)->pluck('course_code', 'course_id');

        $hw = $homeworks->filter(fn ($h) => $h->due_at && $h->due_at->between(now(), $until))
            ->map(fn ($h) => ['kind' => 'homework', 'title' => $h->title, 'due_at' => $h->due_at, 'course_code' => $codes[$h->course_id] ?? '',
                'done' => HomeworkSubmission::where('homework_id', $h->id)->count()]);
        $quizzes = Quiz::whereIn('course_id', $courseIds)->whereBetween('due_at', [now(), $until])->get(['id', 'course_id', 'title', 'due_at'])
            ->map(fn ($q) => ['kind' => 'quiz', 'title' => $q->title, 'due_at' => $q->due_at, 'course_code' => $codes[$q->course_id] ?? '',
                'done' => DB::table('quiz_attempts')->where('quiz_id', $q->id)->distinct()->count('user_id')]);

        return $hw->concat($quizzes)->sortBy('due_at')->take(6)->values();
    }
}
