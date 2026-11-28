<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Course list for the web-admin filters: every course for admins, own courses for teachers. */
trait AdminCoursePicker
{
    use ScopesCourseAccess;

    protected function pickerCourses(Request $request): Collection
    {
        $ids = $this->isStaff($request->user()) ? $this->managedCourseIds($request->user()) : null;

        return Course::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('course_id', $ids))
            ->orderBy('course_code')
            ->get(['course_id', 'course_code', 'course_name']);
    }

    /** Display name: Latin name when set, else the stored name. */
    protected function personName($user): string
    {
        if (! $user) {
            return '—';
        }
        $latin = trim(($user->first_name_latin ?? '').' '.($user->last_name_latin ?? ''));

        return $latin ?: (string) $user->name;
    }
}
