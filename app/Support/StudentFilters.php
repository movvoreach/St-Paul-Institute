<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Students-list filters, shared by the Students page, "select all matching" and bulk printing,
 * so the printed set is exactly the filtered set.
 *
 * Year, semester, faculty, department and course all match ONE enrollment record together
 * (e.g. "enrolled in CRS-107 in 2025-2026 Semester 1"), not five different enrollments.
 */
final class StudentFilters
{
    public const KEYS = ['q', 'academic_year_id', 'semester_id', 'faculty_id', 'department_id', 'course_id', 'status'];

    public static function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,academic_year_id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,semester_id'],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,faculty_id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,department_id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,course_id'],
            'status' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** The validated, non-empty filters from the request. */
    public static function from(Request $request): array
    {
        $request->validate(self::rules());

        return array_filter($request->only(self::KEYS), fn ($v) => $v !== null && $v !== '');
    }

    /**
     * @param  Collection|null  $courseScope  courses the user is limited to (teachers); null = all
     */
    public static function apply(Builder $query, array $f, ?Collection $courseScope = null): Builder
    {
        $enrollment = array_intersect_key($f, array_flip(['academic_year_id', 'semester_id', 'faculty_id', 'department_id', 'course_id']));

        if ($enrollment || $courseScope !== null) {
            $query->whereHas('enrollments', function (Builder $e) use ($enrollment, $courseScope) {
                if (isset($enrollment['academic_year_id'])) {
                    $e->where('academic_year_id', $enrollment['academic_year_id']);
                }
                if (isset($enrollment['semester_id'])) {
                    $e->where('semester_id', $enrollment['semester_id']);
                }
                if (isset($enrollment['course_id'])) {
                    $e->where('course_id', $enrollment['course_id']);
                }
                if (isset($enrollment['department_id']) || isset($enrollment['faculty_id'])) {
                    $e->whereHas('course.department', function (Builder $d) use ($enrollment) {
                        if (isset($enrollment['department_id'])) {
                            $d->where('departments.department_id', $enrollment['department_id']);
                        }
                        if (isset($enrollment['faculty_id'])) {
                            $d->where('departments.faculty_id', $enrollment['faculty_id']);
                        }
                    });
                }
                if ($courseScope !== null) {
                    $e->whereIn('course_id', $courseScope);
                }
            });
        }

        // Archived students are left out unless asked for ("archived" is a pseudo status).
        if (($f['status'] ?? null) === 'archived') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
            if (isset($f['status'])) {
                $query->where('status', $f['status']);
            }
        }
        if (isset($f['q'])) {
            $query->search($f['q']);
        }

        return $query;
    }

    public static function query(array $f, ?Collection $courseScope = null): Builder
    {
        return self::apply(Student::query(), $f, $courseScope);
    }
}
