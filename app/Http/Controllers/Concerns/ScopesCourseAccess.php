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
 *  - Admins and course managers: every course (same rule as CoursePolicy).
 *  - Teachers: only the courses they are assigned to (course_teacher) or have
 *    authored homework/quizzes for. A teacher with no course sees no course
 *    until an admin assigns one.
 *  - Students: the courses they are enrolled in.
 */
trait ScopesCourseAccess
{
    protected function isAdmin(User $u): bool
    {
        return $u->hasRole(['super-admin', 'admin']);
    }

    protected function isSuperAdmin(User $u): bool
    {
        return $u->hasRole('super-admin');
    }

    /** Only a Super Admin may edit, delete or change the roles of a Super Admin account. */
    protected function guardSuperAdminTarget(User $actor, User $target): void
    {
        abort_if($target->hasRole('super-admin') && ! $this->isSuperAdmin($actor), 403, 'Only a Super Admin can change a Super Admin account.');
    }

    /** Only a Super Admin may grant or remove the Super Admin role. */
    protected function guardRoleChange(User $actor, iterable $roleIds): void
    {
        $superId = \App\Models\Role::where('slug', 'super-admin')->value('id');
        abort_if($superId && collect($roleIds)->map(fn ($id) => (int) $id)->contains((int) $superId) && ! $this->isSuperAdmin($actor),
            403, 'Only a Super Admin can grant or remove the Super Admin role.');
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

    /** Course ids of the student's enrollments that are not dropped. */
    protected function activeEnrolledCourseIds(User $u): Collection
    {
        $student = Student::where('email', $u->email)->first();
        if (! $student) {
            return collect();
        }

        return Enrollment::where('student_id', $student->student_id)->where('status', '!=', 'dropped')
            ->pluck('course_id')->map(fn ($id) => (int) $id)->unique()->values();
    }

    /**
     * May this person see the course in the catalogue (title, outline)?
     *  - public: active university accounts; university_students: active students and staff;
     *  - private or archived: only staff who manage it, read-only staff, and its own students.
     */
    protected function canSeeCourse(?User $u, \App\Models\Course $course): bool
    {
        if (! $u || ! $u->isActiveAccount()) {
            return false;
        }

        // Not approved yet (draft / pending / rejected): only the staff who manage it.
        if (! $course->isApproved()) {
            return $this->isStaff($u) && $this->canStudyCourse($u, $course);
        }
        $visibility = $course->visibility ?? 'public';
        if ($visibility === 'public' && ! $course->isArchived()) {
            return true;
        }
        if ($visibility === 'university_students' && ! $course->isArchived()) {
            // University-only courses belong in the catalogue for current
            // students, plus staff who need to manage or review them.
            return $u->hasRole(User::STAFF_ROLES) || Student::query()
                ->where('email', $u->email)
                ->where('status', 'active')
                ->whereNull('archived_at')
                ->exists();
        }

        return $this->canStudyCourse($u, $course);
    }

    /**
     * May this person open the lessons' content (text, video, files)?
     *  - admins / course managers: every course; teachers: their assigned courses;
     *  - support / reviewers: read-only if they hold contents.view;
     *  - students: courses they are enrolled in and have not dropped.
     */
    protected function canStudyCourse(?User $u, \App\Models\Course $course): bool
    {
        if (! $u || ! $u->isActiveAccount()) {
            return false;
        }
        if ($this->isStaff($u)) {
            $ids = $this->managedCourseIds($u);

            return $ids === null || $ids->contains((int) $course->course_id);
        }
        if ($u->isStaff()) {
            return $u->hasPermission('contents.view');
        }

        return $course->isApproved() && $this->activeEnrolledCourseIds($u)->contains((int) $course->course_id);
    }

    /** Course ids a staff member manages (null = every course; empty = none yet). */
    protected function managedCourseIds(User $u): ?Collection
    {
        if ($this->isAdmin($u) || $u->hasRole('course-manager')) {
            return null;
        }

        $teacher = Teacher::where('email', $u->email)->first();
        $ids = $teacher
            ? DB::table('course_teacher')->where('teacher_id', $teacher->teacher_id)->pluck('course_id')
            : collect();

        $own = Homework::where('created_by', $u->id)->pluck('course_id')
            ->merge(Quiz::where('created_by', $u->id)->pluck('course_id'));

        return $ids->merge($own)->map(fn ($id) => (int) $id)->unique()->values();
    }

    /**
     * Courses this user is limited to in the web admin (null = no limit).
     * Admins, support and reviewers see everything; teachers and course
     * managers see only the courses they manage and those courses' students.
     */
    protected function scopedCourseIds(?User $u): ?Collection
    {
        return $u && $this->isStaff($u) && ! $this->isAdmin($u) ? $this->managedCourseIds($u) : null;
    }

    protected function canOpenCourse(User $u, int $courseId): bool
    {
        $ids = $this->scopedCourseIds($u);

        return $ids === null || $ids->contains($courseId);
    }

    /** Only admins and course managers decide who teaches a course. */
    protected function canAssignTeachers(?User $u): bool
    {
        return $u !== null && ($this->isAdmin($u) || $u->hasRole('course-manager'));
    }

    /**
     * Course form input this user may actually set.
     *  - Without courses.publish (teachers): a new course starts private, waiting for
     *    an admin to approve it, and the visibility of an existing course is left alone.
     *  - Without the right to assign teachers: a new course is assigned to its creator,
     *    and nobody else can be attached to a course.
     */
    protected function restrictCourseInput(User $u, array $data, bool $creating): array
    {
        if (! $u->hasPermission('courses.publish')) {
            if ($creating) {
                $data['visibility'] = 'private';
                $data['approval_status'] = 'draft'; // the teacher submits it for review when ready
            } else {
                unset($data['visibility']);
            }
        }

        if (! $this->canAssignTeachers($u)) {
            unset($data['teacher_id']);
            $teacher = $creating ? Teacher::where('email', $u->email)->first() : null;
            if ($teacher) {
                $data['teacher_id'] = $teacher->teacher_id;
            }
        }

        return $data;
    }

    protected function canSeeStudent(User $u, Student $student): bool
    {
        $ids = $this->scopedCourseIds($u);

        return $ids === null
            || Enrollment::where('student_id', $student->student_id)->whereIn('course_id', $ids)->exists();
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
