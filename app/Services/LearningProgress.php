<?php

namespace App\Services;

use App\Models\{Course, LessonProgress, User};

class LearningProgress
{
    public static function forCourse(Course $course, User $user): array
    {
        $ids = $course->lessons()->where('visibility', 'visible')->pluck('content_lesson_id');
        $rows = LessonProgress::where('user_id', $user->id)->where('course_id', $course->course_id)
            ->whereIn('content_lesson_id', $ids)->get();
        $done = $rows->where('status', 'completed')->pluck('content_lesson_id');
        $remaining = $ids->diff($done)->values();

        return [
            'course_id' => $course->course_id,
            'total_lessons' => $ids->count(),
            'completed_lessons' => $done->all(),
            'completed_count' => $done->count(),
            'remaining_lessons' => $remaining->all(),
            'complete' => $ids->isNotEmpty() && $remaining->isEmpty(),
            'percentage' => $ids->count() ? (int) floor(100 * $done->count() / $ids->count()) : 0,
            'study_seconds' => $rows->sum('study_seconds'),
            'last_activity_at' => $rows->max('last_activity_at'),
            'watched' => $rows->pluck('watched_percent', 'content_lesson_id'),
        ];
    }
}
