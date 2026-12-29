<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentLesson extends Model
{
    use SoftDeletes;

    protected $primaryKey = 'content_lesson_id';

    protected $fillable = [
        'course_id',
        'course_module_id',
        'module_number',
        'module_title',
        'title',
        'slug',
        'content_type',
        'summary',
        'body',
        'external_url',
        'file_path',
        'video_url',
        'duration_minutes',
        'position',
        'available_from',
        'available_until',
        'completion_required',
        'visibility',
        'max_score',
        'passing_score',
        'allow_comments',
        'metadata',
        'is_published',
    ];

    protected $casts = [
        'available_from' => 'datetime',
        'available_until' => 'datetime',
        'completion_required' => 'boolean',
        'allow_comments' => 'boolean',
        'is_published' => 'boolean',
        'metadata' => 'array',
    ];

    public function locked(): bool
    {
        return (bool) data_get($this->metadata, 'locked', false)
            || $this->available_from?->isFuture() || $this->available_until?->isPast();
    }

    /** Rules for a list of videos sent as videos[i][title|url|minutes]. */
    public const VIDEO_RULES = [
        'videos' => ['nullable', 'array', 'max:20'],
        'videos.*.title' => ['nullable', 'string', 'max:180'],
        'videos.*.url' => ['required', 'url:http,https', 'max:255'],
        'videos.*.minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
    ];

    /** Drop rows the teacher left completely empty. */
    public static function filledVideoRows(mixed $rows): mixed
    {
        return is_array($rows)
            ? array_values(array_filter($rows, fn ($row) => ! is_array($row) || collect($row)->contains(fn ($v) => filled($v))))
            : $rows;
    }

    /** Keep only the fields we store. */
    public static function cleanVideos(array $rows): array
    {
        return array_map(fn ($row) => [
            'title' => $row['title'] ?? null,
            'url' => $row['url'],
            'minutes' => isset($row['minutes']) ? (int) $row['minutes'] : null,
        ], array_values($rows));
    }

    public function hasUploadedVideo(): bool
    {
        return filled(data_get($this->metadata, 'video.upload_path'));
    }

    /** Linked videos in playing order: the main one (video_url), then metadata.videos. */
    public function linkedVideos(): array
    {
        $extra = array_values(data_get($this->metadata, 'videos') ?? []);

        return $this->video_url && ! $this->hasUploadedVideo()
            ? [['title' => data_get($this->metadata, 'video.title'), 'url' => $this->video_url, 'minutes' => $this->duration_minutes], ...$extra]
            : $extra;
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function courseModule(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id', 'course_module_id');
    }
}
