<?php

namespace App\Services;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Who may read, post in and moderate which course forums. Used by the policies,
 * the web admin and the API so they always agree.
 *
 *  - Admin / Super Admin / Course Manager: every course; may moderate everywhere.
 *  - Teacher: only assigned courses (course_teacher); may moderate those.
 *  - Support / Reviewer: may read every course, nothing else.
 *  - Student: courses they are enrolled in (not dropped); may post and reply.
 *
 * Results are cached on the current request, because list pages ask once per row.
 */
class DiscussionAccessService
{
    use ScopesCourseAccess;

    /** @return array{perms: array<int,string>, staff: bool, read: ?Collection, moderate: ?Collection} */
    public function profile(User $user): array
    {
        $key = 'forum_access.'.$user->id;
        $request = request();
        if ($request->attributes->has($key)) {
            return $request->attributes->get($key);
        }

        $perms = $request->attributes->get('user_permission_set');
        if ($perms === null || ! $request->user() || $request->user()->id !== $user->id) {
            $perms = $user->permissions();
        }

        $teaching = $this->isStaff($user); // admin, course manager, teacher
        $staff = $user->isStaff();         // also support / reviewer

        if ($teaching) {
            $managed = $this->managedCourseIds($user); // null = every course
            $read = $managed;
            $moderate = in_array('discussions.moderate', $perms, true) ? $managed : collect();
        } elseif ($staff) {
            $read = null;
            $moderate = collect();
        } else {
            $read = $this->studentCourseIds($user);
            $moderate = collect();
        }

        $profile = ['perms' => $perms, 'staff' => $staff, 'read' => $read, 'moderate' => $moderate];
        $request->attributes->set($key, $profile);

        return $profile;
    }

    public function can(User $user, string $permission): bool
    {
        return in_array($permission, $this->profile($user)['perms'], true);
    }

    /** Course ids whose forum the user may read (null = every course). */
    public function readableCourseIds(User $user): ?Collection
    {
        return $this->can($user, 'discussions.view') ? $this->profile($user)['read'] : collect();
    }

    /** Course ids the user moderates (null = every course). */
    public function moderatedCourseIds(User $user): ?Collection
    {
        return $this->profile($user)['moderate'];
    }

    public function canRead(User $user, int $courseId): bool
    {
        $ids = $this->readableCourseIds($user);

        return $ids === null || $ids->contains($courseId);
    }

    public function canModerate(User $user, int $courseId): bool
    {
        $ids = $this->moderatedCourseIds($user);

        return $ids === null || $ids->contains($courseId);
    }

    /** Moderates at least one course (shows the moderation tools / reports queue). */
    public function isModerator(User $user): bool
    {
        $ids = $this->moderatedCourseIds($user);

        return $ids === null || $ids->isNotEmpty();
    }

    public function isStaffMember(User $user): bool
    {
        return $this->profile($user)['staff'];
    }

    /** Courses a student is enrolled in and has not dropped. */
    private function studentCourseIds(User $user): Collection
    {
        $student = Student::where('email', $user->email)->first();
        if (! $student) {
            return collect();
        }

        return Enrollment::where('student_id', $student->student_id)
            ->where('status', '!=', 'dropped')
            ->pluck('course_id')->map(fn ($id) => (int) $id)->unique()->values();
    }
}
