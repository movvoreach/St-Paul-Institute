<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\HomeworkSubmission;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\User;
use App\Support\GradingPolicy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Academic transcripts, built read-only from the stored records:
 * enrollments (year, semester, status), homework grades, best quiz attempts and attendance,
 * graded with the institute's existing rule (GradingPolicy).
 *
 * Works on many students at once with a fixed number of queries (no N+1),
 * so a single transcript and a bulk print of 200 use the same code.
 */
class TranscriptService
{
    /**
     * @param  Collection<int, Student>  $students
     * @return Collection<int, array> one transcript per student, in the given order
     */
    public function forStudents(Collection $students, ?Course $focusCourse = null): Collection
    {
        $students = $students->unique('student_id')->values();
        $ids = $students->pluck('student_id');

        $enrollments = Enrollment::with(['course.department.faculty', 'academicYear'])
            ->whereIn('student_id', $ids)
            ->orderBy('enrollment_date')->orderBy('enrollment_id')
            ->get();
        $courseIds = $enrollments->pluck('course_id')->unique()->values();

        $semesters = DB::table('semesters')->whereIn('semester_id', $enrollments->pluck('semester_id')->filter()->unique())
            ->get()->keyBy('semester_id');

        $users = User::whereIn('email', $students->pluck('email')->filter())->get()->keyBy('email');
        $userIds = $users->pluck('id');

        // Homework % per user per course (graded work only, as in the gradebook).
        $homework = HomeworkSubmission::query()
            ->join('homeworks', 'homeworks.id', '=', 'homework_submissions.homework_id')
            ->whereIn('homework_submissions.user_id', $userIds)
            ->whereIn('homeworks.course_id', $courseIds)
            ->where('homework_submissions.status', 'graded')
            ->where('homeworks.max_points', '>', 0)
            ->get(['homework_submissions.user_id', 'homeworks.course_id', 'homework_submissions.grade', 'homeworks.max_points'])
            ->groupBy(fn ($r) => $r->user_id.'-'.$r->course_id)
            ->map(fn ($rows) => (int) round($rows->avg(fn ($r) => $r->grade / $r->max_points * 100)));

        // Quiz % per user per course: average of the best attempt at each quiz.
        $quizzes = QuizAttempt::query()
            ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->whereIn('quiz_attempts.user_id', $userIds)
            ->whereIn('quizzes.course_id', $courseIds)
            ->groupBy('quiz_attempts.user_id', 'quizzes.course_id', 'quiz_attempts.quiz_id')
            ->get(['quiz_attempts.user_id', 'quizzes.course_id', DB::raw('max(quiz_attempts.percent) as best')])
            ->groupBy(fn ($r) => $r->user_id.'-'.$r->course_id)
            ->map(fn ($rows) => (int) round($rows->avg('best')));

        // Attendance % per student per course (present + late count as attended).
        $attendance = Attendance::whereIn('student_id', $ids)->whereIn('course_id', $courseIds)
            ->select('student_id', 'course_id',
                DB::raw("sum(case when status in ('present','late') then 1 else 0 end) as attended"),
                DB::raw('count(*) as total'))
            ->groupBy('student_id', 'course_id')->get()
            ->mapWithKeys(fn ($r) => [$r->student_id.'-'.$r->course_id => $r->total ? (int) round($r->attended / $r->total * 100) : null]);

        $byStudent = $enrollments->groupBy('student_id');

        return $students->map(fn (Student $s) => $this->build(
            $s,
            $users[$s->email] ?? null,
            $byStudent[$s->student_id] ?? collect(),
            $semesters, $homework, $quizzes, $attendance, $focusCourse
        ));
    }

    private function build(Student $student, ?User $user, Collection $enrollments, Collection $semesters,
        Collection $homework, Collection $quizzes, Collection $attendance, ?Course $focus): array
    {
        // One row per course per year/semester: an accidental duplicate record is shown once (the latest).
        $enrollments = $enrollments
            ->groupBy(fn ($e) => $e->course_id.'|'.($e->academic_year_id ?? 0).'|'.($e->semester_id ?? 0))
            ->map->last()->values();

        $rows = $enrollments->map(function (Enrollment $e) use ($student, $user, $semesters, $homework, $quizzes, $attendance, $focus) {
            $key = ($user?->id ?? 0).'-'.$e->course_id;
            $overall = GradingPolicy::overall($homework[$key] ?? null, $quizzes[$key] ?? null, $attendance[$student->student_id.'-'.$e->course_id] ?? null);

            return $this->row($e, $overall, $semesters[$e->semester_id]->semester_name ?? null, $focus);
        });

        $years = $rows->groupBy(fn ($r) => $r['year_id'] ?? 0)
            ->sortBy(fn ($rs) => $rs->first()['year_start'] ?? '9999-12-31')
            ->map(fn ($rs) => [
                'name' => $rs->first()['year_name'],
                'semesters' => $rs->groupBy(fn ($r) => $r['semester_id'] ?? 0)
                    ->sortKeys()
                    ->map(fn ($sr) => ['name' => $sr->first()['semester_name'], 'rows' => $sr->values()])
                    ->values(),
            ])->values();

        // GPA per semester and running CGPA, in chronological order.
        $running = collect();
        foreach ($years as $yi => $year) {
            foreach ($year['semesters'] as $si => $sem) {
                $running = $running->merge($sem['rows']);
                $sem['gpa'] = $this->gpa($sem['rows']);
                $sem['cgpa'] = $this->gpa($running);
                $sem['credits_earned'] = $this->creditSum($sem['rows']->where('passed', true));
                $year['semesters'][$si] = $sem;
            }
            $years[$yi] = $year;
        }

        // The student's own program when recorded; otherwise the department most of their courses belong to.
        $department = $student->program ?? $enrollments->map(fn ($e) => $e->course?->department)->filter()
            ->groupBy('department_id')->sortByDesc(fn ($g) => $g->count())->first()?->first();
        $latestYear = $enrollments->filter(fn ($e) => $e->academicYear)->sortBy(fn ($e) => $e->academicYear->start_date)->last();

        $completed = $rows->where('state', 'graded');

        return [
            'student' => $student,
            'photo' => $user?->avatar_url,
            'department' => $department,
            'faculty' => $department?->faculty,
            'program' => $student->program,
            'year_level' => $student->year_level,
            'admission_year' => $student->admissionYear?->year_name,
            'latest_year' => $latestYear?->academicYear?->year_name,
            'latest_semester' => $latestYear ? ($semesters[$latestYear->semester_id]->semester_name ?? null) : null,
            'focus' => $focus,
            'years' => $years,
            'summary' => [
                'courses' => $rows->count(),
                'graded' => $completed->count(),
                'passed' => $completed->where('passed', true)->count(),
                'failed' => $completed->where('passed', false)->count(),
                'in_progress' => $rows->where('state', 'in_progress')->count(),
                'not_graded' => $rows->where('state', 'not_graded')->count(),
                'withdrawn' => $rows->where('state', 'withdrawn')->count(),
                'cgpa' => $this->gpa($rows),
                'credits_attempted' => $this->creditSum($completed),
                'credits_earned' => $this->creditSum($completed->where('passed', true)),
                'gpa_configured' => ! empty(config('academic.grade_points')),
                'credits_configured' => config('academic.credits.default') !== null || ! empty(config('academic.credits.by_course_code')),
            ],
        ];
    }

    /**
     * A transcript line. Only completed enrollments get a final grade;
     * courses still being studied show "IP" and dropped ones "W", never a provisional score.
     */
    private function row(Enrollment $e, ?int $overall, ?string $semesterName, ?Course $focus): array
    {
        $state = match ($e->status) {
            'completed' => $overall === null ? 'not_graded' : 'graded',
            'studying' => 'in_progress',
            'dropped' => 'withdrawn',
            default => 'other',
        };
        // A finalized (saved) result is official: it wins over the live gradebook.
        if ($e->isFinalized()) {
            $state = 'graded';
            $overall = $e->final_score;
        }
        $graded = $state === 'graded';
        $letter = $graded ? ($e->isFinalized() ? $e->final_letter : GradingPolicy::letter($overall)) : null;
        $code = $e->course?->course_code;

        return [
            'enrollment_id' => $e->enrollment_id,
            'course_id' => $e->course_id,
            'code' => $code,
            'name' => $e->course?->course_name ?? '—',
            'credits' => $e->isFinalized() && $e->credits !== null ? (float) $e->credits : GradingPolicy::credits($code, $e->course?->credits),
            'score' => $graded ? $overall : null,
            'letter' => $letter,
            'points' => $graded ? ($e->isFinalized() && $e->grade_points !== null ? (float) $e->grade_points : GradingPolicy::gradePoints($letter)) : null,
            'finalized' => $e->isFinalized(),
            'passed' => $graded ? GradingPolicy::passed($overall) : null,
            'state' => $state,
            'status' => $e->status,
            'focus' => $focus && $focus->course_id === $e->course_id,
            'year_id' => $e->academic_year_id,
            'year_name' => $e->academicYear?->year_name,
            'year_start' => $e->academicYear?->start_date,
            'semester_id' => $e->semester_id,
            'semester_name' => $semesterName,
        ];
    }

    /** Credit-weighted GPA over graded rows that have both grade points and credits; null if none. */
    private function gpa(Collection $rows): ?float
    {
        $usable = $rows->filter(fn ($r) => $r['state'] === 'graded' && $r['points'] !== null && $r['credits']);
        $credits = $usable->sum('credits');

        return $credits > 0 ? round($usable->sum(fn ($r) => $r['points'] * $r['credits']) / $credits, 2) : null;
    }

    private function creditSum(Collection $rows): ?float
    {
        $with = $rows->filter(fn ($r) => $r['credits'] !== null);

        return $with->isEmpty() ? null : (float) $with->sum('credits');
    }
}
