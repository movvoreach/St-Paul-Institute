<?php

namespace App\Services;

use App\Models\ContentLesson;
use App\Models\Homework;
use App\Models\LessonProgress;
use App\Models\Quiz;

final class CourseWorkCompletion
{
    public static function satisfied(int $course, int $user, string $type): bool
    {
        $quiz = $type === 'quiz';
        $work = ($quiz ? Quiz::query() : Homework::query())
            ->where('course_id', $course)->where('is_published', true);

        return $work->exists() && !$work->whereDoesntHave($quiz ? 'attempts' : 'submissions',
            function ($query) use ($user, $quiz) {
                $query->where('user_id', $user);
                if ($quiz) {
                    $query->where('passed', true);
                } else {
                    $query->whereNotNull('submitted_at');
                }
            })->exists();
    }

    public static function record(int $course, int $user, string $type): void
    {
        $ids = ContentLesson::where('course_id', $course)->where('visibility', 'visible')
            ->where('content_type', $type)->pluck('content_lesson_id');
        if ($ids->isEmpty() || !self::satisfied($course, $user, $type)) {
            return;
        }
        foreach ($ids as $id) {
            $progress = LessonProgress::firstOrNew(['user_id' => $user, 'content_lesson_id' => $id]);
            if ($progress->status !== 'completed') {
                $progress->fill(['course_id' => $course, 'status' => 'completed', 'completed_at' => now()])->save();
            }
        }
    }
}
