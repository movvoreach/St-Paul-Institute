<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ContentLesson;
use App\Models\Enrollment;
use App\Models\HomeworkSubmission;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only academic record of one student, built from the existing tables
 * (enrollments, attendances, homework submissions, quiz attempts, lesson progress).
 * Nothing here writes: every past year, semester and result stays as stored.
 *
 * $courseIds limits the record to some courses (a teacher sees only their own);
 * null means every course.
 */
class StudentAcademicRecordService
{
    public function build(Student $student, ?Collection $courseIds = null): array
    {
        $enrollments = Enrollment::with(['course.department.faculty', 'academicYear'])
            ->where('student_id', $student->student_id)
            ->when($courseIds !== null, fn ($q) => $q->whereIn('course_id', $courseIds))
            ->orderBy('enrollment_date')->orderBy('enrollment_id')
            ->get();

        $semesters = DB::table('semesters')->whereIn('semester_id', $enrollments->pluck('semester_id')->filter()->unique())->get()->keyBy('semester_id');
        $rooms = DB::table('class_rooms')->whereIn('class_room_id', $enrollments->pluck('class_room_id')->filter()->unique())->get()->keyBy('class_room_id');

        $enrollments->each(function (Enrollment $e) use ($semesters, $rooms) {
            $e->setAttribute('semester_name', $semesters[$e->semester_id]->semester_name ?? null);
            $e->setAttribute('class_room', $rooms[$e->class_room_id] ?? null);
        });

        $courseIdList = $enrollments->pluck('course_id')->unique()->values();
        $user = $student->email ? User::where('email', $student->email)->first() : null;
        $results = $this->results($student, $user, $courseIdList);

        return [
            'user' => $user,
            'enrollments' => $enrollments,
            'current' => $this->current($student, $enrollments),
            'courses' => $this->courseRows($enrollments, $results),
            'years' => $this->history($enrollments),
            'homework' => $results['homework'],
            'quizzes' => $results['quizzes'],
            'stats' => [
                'courses' => $courseIdList->count(),
                'studying' => $enrollments->where('status', 'studying')->count(),
                'completed' => $enrollments->where('status', 'completed')->count(),
                'years' => $enrollments->pluck('academic_year_id')->filter()->unique()->count(),
                'attendance' => $results['attendanceRate'],
            ],
        ];
    }

    /** Current year / semester / department: taken from the most recent enrollment that has them. */
    private function current(Student $student, Collection $enrollments): array
    {
        $dated = $enrollments->filter(fn ($e) => $e->academicYear)
            ->sortBy(fn ($e) => [$e->academicYear->start_date, $e->semester_id ?? 0, $e->enrollment_date]);
        $latest = $dated->last();
        $active = $enrollments->where('status', 'studying');
        $deptSource = ($active->isNotEmpty() ? $active : $enrollments)->map(fn ($e) => $e->course?->department)->filter();
        $department = $deptSource->groupBy('department_id')->sortByDesc(fn ($g) => $g->count())->first()?->first();

        return [
            'academic_year' => $latest?->academicYear,
            'semester' => $latest?->semester_name,
            'department' => $department,
            'faculty' => $department?->faculty,
            'enrollment_status' => $active->isNotEmpty() ? 'studying' : ($enrollments->isNotEmpty() ? 'not_studying' : 'none'),
            'student_status' => $student->status,
        ];
    }

    /** Homework, quiz, attendance and lesson-progress results, keyed by course. */
    private function results(Student $student, ?User $user, Collection $courseIds): array
    {
        $homework = $user
            ? HomeworkSubmission::with('homework')->where('user_id', $user->id)
                ->whereHas('homework', fn ($q) => $q->whereIn('course_id', $courseIds))
                ->orderByDesc('submitted_at')->get()
            : collect();

        // Best attempt per quiz; every attempt stays stored.
        $quizzes = $user
            ? QuizAttempt::with('quiz')->where('user_id', $user->id)
                ->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
                ->get()->groupBy('quiz_id')
                ->map(fn ($attempts) => $attempts->sortByDesc('percent')->first()->setAttribute('attempts', $attempts->count()))
                ->values()
            : collect();

        $attendance = Attendance::where('student_id', $student->student_id)->whereIn('course_id', $courseIds)
            ->select('course_id', 'status', DB::raw('count(*) as n'))->groupBy('course_id', 'status')->get()
            ->groupBy('course_id');

        $lessons = ContentLesson::whereIn('course_id', $courseIds)->where('visibility', 'visible')
            ->select('course_id', DB::raw('count(*) as n'))->groupBy('course_id')->pluck('n', 'course_id');
        $done = $user
            ? LessonProgress::where('user_id', $user->id)->whereIn('course_id', $courseIds)->where('status', 'completed')
                ->select('course_id', DB::raw('count(*) as n'))->groupBy('course_id')->pluck('n', 'course_id')
            : collect();

        $all = $attendance->flatten();
        $present = $all->whereIn('status', ['present', 'late'])->sum('n');
        $marked = $all->sum('n');

        return [
            'homework' => $homework,
            'quizzes' => $quizzes,
            'attendance' => $attendance,
            'lessons' => $lessons,
            'done' => $done,
            'attendanceRate' => $marked ? (int) round($present / $marked * 100) : null,
        ];
    }

    private function courseRows(Collection $enrollments, array $r): Collection
    {
        return $enrollments->map(function (Enrollment $e) use ($r) {
            $cid = $e->course_id;
            // Same definition as the gradebook: graded work only.
            $hw = $r['homework']->filter(fn ($s) => $s->homework?->course_id === $cid && $s->status === 'graded' && $s->grade !== null && $s->homework->max_points);
            $qz = $r['quizzes']->filter(fn ($a) => $a->quiz?->course_id === $cid);
            $att = $r['attendance'][$cid] ?? collect();
            $marked = $att->sum('n');
            $lessons = (int) ($r['lessons'][$cid] ?? 0);

            return [
                'enrollment' => $e,
                'course' => $e->course,
                'homework_pct' => $hw->isNotEmpty() ? (int) round($hw->avg(fn ($s) => $s->grade / $s->homework->max_points * 100)) : null,
                'homework_count' => $hw->count(),
                'quiz_pct' => $qz->isNotEmpty() ? (int) round($qz->avg('percent')) : null,
                'quiz_count' => $qz->count(),
                'attendance_pct' => $marked ? (int) round($att->whereIn('status', ['present', 'late'])->sum('n') / $marked * 100) : null,
                'attendance_marked' => $marked,
                'progress_pct' => $lessons ? (int) min(100, round(((int) ($r['done'][$cid] ?? 0)) / $lessons * 100)) : null,
            ];
        });
    }

    /** Academic years (oldest first), each with its semesters and the courses taken in them. */
    private function history(Collection $enrollments): Collection
    {
        return $enrollments->groupBy(fn ($e) => $e->academic_year_id ?? 0)
            ->map(fn ($rows, $yearId) => [
                'year' => $rows->first()->academicYear,
                'start' => $rows->first()->academicYear?->start_date,
                'semesters' => $rows->groupBy(fn ($e) => $e->semester_name ?? '')->sortKeys(),
                'count' => $rows->count(),
            ])
            ->sortBy(fn ($y) => $y['start'] ?? '9999')
            ->values();
    }
}
