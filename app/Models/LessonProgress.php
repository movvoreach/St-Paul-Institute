<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    protected $fillable = ['user_id', 'course_id', 'content_lesson_id', 'status', 'completed_at', 'watched_percent'];

    protected $hidden = ['notes', 'bookmarked'];

    protected $casts = ['completed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(function (self $progress) {
            if ($progress->status !== 'completed' || !($progress->wasRecentlyCreated || $progress->wasChanged('status'))) {
                return;
            }

            $email = User::whereKey($progress->user_id)->value('email');
            if (!$email) return;

            $enrollment = Enrollment::where('course_id', $progress->course_id)
                ->where('status', '!=', 'dropped')
                ->whereHas('student', fn ($query) => $query->where('email', $email))
                ->first();
            if ($enrollment) {
                app(\App\Services\CertificateService::class)->issue($enrollment);
            }
        });
    }
}
