<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only reports (students, enrollments, grades, attendance) for screen, Excel and print/PDF.
 * $scope = course ids the user may see (null = everything), as in the rest of the admin.
 * Every report returns: columns, and either a query + row mapper (big lists, paginated/chunked)
 * or an already-built collection of rows (per-course reports, always small).
 */
class ReportService
{
    public const TYPES = [
        'students' => ['icon' => 'fa-user-graduate', 'kh' => 'របាយការណ៍និស្សិត', 'en' => 'Students', 'desc' => 'បញ្ជីនិស្សិត ជំនាញ ឆ្នាំ ស្ថានភាព និង CGPA'],
        'enrollments' => ['icon' => 'fa-user-plus', 'kh' => 'របាយការណ៍ការចុះឈ្មោះ', 'en' => 'Enrollments', 'desc' => 'ការចុះឈ្មោះតាមវគ្គ ឆ្នាំសិក្សា ឆមាស និងលទ្ធផល'],
        'grades' => ['icon' => 'fa-graduation-cap', 'kh' => 'របាយការណ៍ពិន្ទុ', 'en' => 'Grades', 'desc' => 'សៀវភៅពិន្ទុតាមវគ្គ៖ កិច្ចការ តេស្ត វត្តមាន និងលទ្ធផលផ្លូវការ'],
        'attendance' => ['icon' => 'fa-clipboard-check', 'kh' => 'របាយការណ៍វត្តមាន', 'en' => 'Attendance', 'desc' => 'វត្តមានតាមនិស្សិត៖ មក យឺត អវត្តមាន ច្បាប់ និងអត្រា'],
    ];

    public function __construct(private readonly GradebookService $gradebook) {}

    /**
     * @return array{columns: list<string>, query?: Builder, map?: callable, rows?: Collection, needs?: string, summary: array}
     */
    public function build(string $type, array $f, ?Collection $scope, bool $personal = true): array
    {
        return match ($type) {
            'students' => $this->students($f, $scope, $personal),
            'enrollments' => $this->enrollments($f, $scope),
            'grades' => $this->grades($f, $scope),
            'attendance' => $this->attendance($f, $scope),
        };
    }

    /** Human-readable list of the active filters, for the file header. */
    public function describeFilters(array $f): string
    {
        $parts = [];
        if (! empty($f['course_id'])) {
            $c = Course::find($f['course_id']);
            $parts[] = 'Course: '.($c ? $c->course_code.' '.$c->course_name : '#'.$f['course_id']);
        }
        if (! empty($f['department_id'])) {
            $parts[] = 'Program: '.(DB::table('departments')->where('department_id', $f['department_id'])->value('department_name') ?? '#');
        }
        if (! empty($f['year_level'])) {
            $parts[] = 'Year level: '.$f['year_level'];
        }
        if (! empty($f['academic_year_id'])) {
            $parts[] = 'Academic year: '.(DB::table('academic_years')->where('academic_year_id', $f['academic_year_id'])->value('year_name') ?? '#');
        }
        if (! empty($f['semester_id'])) {
            $parts[] = 'Semester: '.(DB::table('semesters')->where('semester_id', $f['semester_id'])->value('semester_name') ?? '#');
        }
        foreach (['status' => 'Status', 'from' => 'From', 'to' => 'To'] as $k => $label) {
            if (! empty($f[$k])) {
                $parts[] = "{$label}: {$f[$k]}";
            }
        }

        return $parts ? implode(' · ', $parts) : 'All records';
    }

    // ---------------------------------------------------------------- Students

    private function students(array $f, ?Collection $scope, bool $personal): array
    {
        $q = Student::query()
            ->with(['program:department_id,department_name', 'admissionYear:academic_year_id,year_name'])
            ->withCount('enrollments')
            ->withCount(['enrollments as finalized_count' => fn ($e) => $e->whereNotNull('result_finalized_at')])
            ->addSelect([
                'quality_points' => Enrollment::selectRaw('sum(grade_points * credits)')->whereColumn('enrollments.student_id', 'students.student_id')->whereNotNull('result_finalized_at'),
                'credit_total' => Enrollment::selectRaw('sum(credits)')->whereColumn('enrollments.student_id', 'students.student_id')->whereNotNull('result_finalized_at')->whereNotNull('grade_points'),
            ])
            ->when($scope !== null, fn ($q) => $q->whereIn('student_id', Enrollment::whereIn('course_id', $scope)->select('student_id')))
            ->when($f['department_id'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($f['year_level'] ?? null, fn ($q, $v) => $q->where('year_level', $v))
            ->when($f['course_id'] ?? null, fn ($q, $v) => $q->whereIn('student_id', Enrollment::where('course_id', $v)->select('student_id')))
            ->when(($f['status'] ?? null) === 'archived', fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->when(in_array($f['status'] ?? null, ['active', 'inactive'], true), fn ($q) => $q->where('status', $f['status']))
            ->orderBy('student_code');

        $columns = ['Student ID', 'Khmer name', 'Latin name', 'Gender'];
        if ($personal) {
            array_push($columns, 'Date of birth', 'Phone', 'Email');
        }
        array_push($columns, 'Program', 'Year level', 'Admission year', 'Status', 'Enrollments', 'Finalized courses', 'Credits earned', 'CGPA');

        $map = function (Student $s) use ($personal) {
            $row = [$s->student_code, trim($s->first_name.' '.$s->last_name), trim($s->first_name_latin.' '.$s->last_name_latin), $s->gender];
            if ($personal) {
                array_push($row, $s->date_of_birth ? substr((string) $s->date_of_birth, 0, 10) : null, $s->phone, $s->email);
            }
            $credits = (float) $s->credit_total;
            array_push($row, $s->program?->department_name, $s->year_level, $s->admissionYear?->year_name,
                $s->archived_at ? 'archived' : $s->status, (int) $s->enrollments_count, (int) $s->finalized_count,
                $credits ?: null, $credits > 0 ? round((float) $s->quality_points / $credits, 2) : null);

            return $row;
        };

        return ['columns' => $columns, 'query' => $q, 'map' => $map, 'summary' => ['total' => (clone $q)->count()]];
    }

    // ---------------------------------------------------------------- Enrollments

    private function enrollments(array $f, ?Collection $scope): array
    {
        $q = Enrollment::query()
            ->with(['student:student_id,student_code,first_name,last_name,first_name_latin,last_name_latin', 'course:course_id,course_code,course_name', 'academicYear:academic_year_id,year_name', 'semester:semester_id,semester_name'])
            ->when($scope !== null, fn ($q) => $q->whereIn('course_id', $scope))
            ->when($f['course_id'] ?? null, fn ($q, $v) => $q->where('course_id', $v))
            ->when($f['academic_year_id'] ?? null, fn ($q, $v) => $q->where('academic_year_id', $v))
            ->when($f['semester_id'] ?? null, fn ($q, $v) => $q->where('semester_id', $v))
            ->when(($f['status'] ?? null) === 'needs_review', fn ($q) => $q->where(fn ($w) => $w->whereNull('academic_year_id')->orWhereNull('semester_id')))
            ->when(in_array($f['status'] ?? null, ['studying', 'completed', 'dropped'], true), fn ($q) => $q->where('status', $f['status']))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('enrollment_date', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('enrollment_date', '<=', $v))
            ->orderByDesc('enrollment_date')->orderBy('enrollment_id');

        $columns = ['Student ID', 'Student', 'Course code', 'Course', 'Academic year', 'Semester', 'Enrollment date', 'Status', 'Final score', 'Letter', 'Grade points', 'Credits', 'Finalized on'];
        $map = fn (Enrollment $e) => [
            $e->student?->student_code,
            trim(($e->student?->first_name_latin ?? '').' '.($e->student?->last_name_latin ?? '')) ?: trim(($e->student?->first_name ?? '').' '.($e->student?->last_name ?? '')),
            $e->course?->course_code, $e->course?->course_name,
            $e->academicYear?->year_name ?? '— needs review', $e->semester?->semester_name ?? '— needs review',
            $e->enrollment_date ? substr((string) $e->enrollment_date, 0, 10) : null, $e->status,
            $e->final_score !== null ? (float) $e->final_score : null, $e->final_letter,
            $e->grade_points !== null ? (float) $e->grade_points : null, $e->credits !== null ? (float) $e->credits : null,
            $e->result_finalized_at?->format('Y-m-d'),
        ];

        $counts = (clone $q)->reorder()->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return ['columns' => $columns, 'query' => $q, 'map' => $map, 'summary' => ['total' => $counts->sum()] + $counts->all()];
    }

    // ---------------------------------------------------------------- Grades (one course)

    private function grades(array $f, ?Collection $scope): array
    {
        $columns = ['Student ID', 'Latin name', 'Khmer name', 'Homework %', 'Homework done', 'Quiz %', 'Quizzes done', 'Attendance %', 'Overall %', 'Letter', 'Pass', 'Official score', 'Official letter', 'Enrollment status'];
        $course = ! empty($f['course_id']) ? Course::find($f['course_id']) : null;
        if (! $course || ($scope !== null && ! $scope->contains($course->course_id))) {
            return ['columns' => $columns, 'rows' => collect(), 'needs' => 'course', 'summary' => []];
        }

        [$rows, $summary] = $this->gradebook->forCourse($course);
        $rows = $rows->map(fn ($r) => [
            $r['code'], $r['name'], $r['name_kh'],
            $r['homework'], $r['homework_done'].'/'.$r['homework_total'],
            $r['quiz'], $r['quiz_done'].'/'.$r['quiz_total'],
            $r['attendance'], $r['overall'], $r['letter'],
            $r['overall'] === null ? null : ($r['overall'] >= \App\Support\GradingPolicy::PASS_MARK ? 'Yes' : 'No'),
            $r['final_score'] !== null ? (float) $r['final_score'] : null, $r['final_letter'], $r['enrollment_status'],
        ])->values();

        return ['columns' => $columns, 'rows' => $rows, 'summary' => [
            'total' => $summary['students'], 'average' => $summary['avg'], 'pass' => $summary['pass'],
            'graded' => $summary['graded_students'], 'finalized' => $summary['finalized'],
        ], 'course' => $course];
    }

    // ---------------------------------------------------------------- Attendance

    private function attendance(array $f, ?Collection $scope): array
    {
        $base = Attendance::query()
            ->when($scope !== null, fn ($q) => $q->whereIn('course_id', $scope))
            ->when($f['course_id'] ?? null, fn ($q, $v) => $q->where('course_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('attended_on', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('attended_on', '<=', $v));

        $sum = fn (string $status) => DB::raw("sum(case when status = '{$status}' then 1 else 0 end) as {$status}");
        $q = (clone $base)->select('student_id', 'course_id', $sum('present'), $sum('late'), $sum('absent'), $sum('excused'), DB::raw('count(*) as recorded'))
            ->groupBy('student_id', 'course_id')->orderBy('course_id')->orderBy('student_id');

        $columns = ['Student ID', 'Student', 'Course code', 'Course', 'Present', 'Late', 'Absent', 'Excused', 'Sessions recorded', 'Attendance %'];
        $students = fn (Collection $ids) => Student::whereIn('student_id', $ids)->get(['student_id', 'student_code', 'first_name', 'last_name', 'first_name_latin', 'last_name_latin'])->keyBy('student_id');
        $courses = Course::pluck('course_name', 'course_id');
        $codes = Course::pluck('course_code', 'course_id');

        // Rows here are aggregates, so the mapper receives a page/chunk to load names in one query.
        $mapMany = function (Collection $chunk) use ($students, $courses, $codes) {
            $names = $students($chunk->pluck('student_id'));

            return $chunk->map(function ($r) use ($names, $courses, $codes) {
                $s = $names[$r->student_id] ?? null;
                $recorded = (int) $r->recorded;

                return [
                    $s?->student_code, $s ? (trim($s->first_name_latin.' '.$s->last_name_latin) ?: trim($s->first_name.' '.$s->last_name)) : '#'.$r->student_id,
                    $codes[$r->course_id] ?? null, $courses[$r->course_id] ?? null,
                    (int) $r->present, (int) $r->late, (int) $r->absent, (int) $r->excused, $recorded,
                    $recorded ? (int) round(((int) $r->present + (int) $r->late) / $recorded * 100) : null,
                ];
            });
        };

        $totals = (clone $base)->toBase()->selectRaw("count(*) as recorded, sum(case when status in ('present','late') then 1 else 0 end) as attended")->first();

        return ['columns' => $columns, 'query' => $q, 'mapMany' => $mapMany, 'summary' => [
            'total' => DB::query()->fromSub((clone $q)->reorder(), 'a')->count(),
            'sessions' => (int) ($totals->recorded ?? 0),
            'rate' => ($totals->recorded ?? 0) ? (int) round($totals->attended / $totals->recorded * 100) : null,
        ]];
    }
}
