<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Enrollment;
use App\Models\Homework;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Which courses a user may see or manage.
 *
 *  - Admins: every course.
 *  - Teachers / course managers: the courses they are assigned to (course_teacher)
 *    or have authored homework/quizzes for. A teacher with no courses yet may
 *    work with every course so a fresh account is not locked out.
 *  - Students: the courses they are enrolled in.
 */
trait ScopesCourseAccess
{
    protected function isAdmin(User $u): bool
    {
        return $u->hasRole(['super-admin', 'admin']);
    }

    protected function isStaff(User $u): bool
    {
        return $u->hasRole(['super-admin', 'admin', 'instructor', 'teacher', 'course-manager']);
    }

    /** Course ids the student is enrolled in. */
    protected function enrolledCourseIds(User $u): Collection
    {
        $student = Student::where('email', $u->email)->first();
        if (! $student) {
            return collect();
        }

        return Enrollment::where('student_id', $student->student_id)->pluck('course_id')->unique()->values();
    }

    /** Course ids a staff member manages (null = every course). */
    protected function managedCourseIds(User $u): ?Collection
    {
        if ($this->isAdmin($u)) {
            return null;
        }

        $teacher = Teacher::where('email', $u->email)->first();
        $ids = $teacher
            ? DB::table('course_teacher')->where('teacher_id', $teacher->teacher_id)->pluck('course_id')
            : collect();

        $own = Homework::where('created_by', $u->id)->pluck('course_id')
            ->merge(Quiz::where('created_by', $u->id)->pluck('course_id'));

        $all = $ids->merge($own)->map(fn ($id) => (int) $id)->unique()->values();

        return $all->isEmpty() ? null : $all;
    }

    protected function courseIdsFor(User $u): ?Collection
    {
        return $this->isStaff($u) ? $this->managedCourseIds($u) : $this->enrolledCourseIds($u);
    }

    protected function scopeCourses($query, User $u)
    {
        $ids = $this->courseIdsFor($u);

        return $ids === null ? $query : $query->whereIn('course_id', $ids);
    }

    /** Staff may manage a course only if it is one of theirs (or they manage every course). */
    protected function canManageCourse(User $u, int $courseId): bool
    {
        if (! $this->isStaff($u)) {
            return false;
        }
        $ids = $this->managedCourseIds($u);

        return $ids === null || $ids->contains($courseId);
    }
}
