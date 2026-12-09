<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A forum thread in a course: a question (can be marked solved) or an open discussion. */
class DiscussionPost extends Model
{
    use SoftDeletes;

    public const TYPES = ['question', 'discussion'];

    /** Authors may change or remove their own post for this many minutes. */
    public const EDIT_WINDOW_MINUTES = 30;

    protected $primaryKey = 'discussion_post_id';

    protected $fillable = [
        'course_id', 'content_lesson_id', 'user_id', 'type', 'title', 'body', 'image_path', 'status',
        'is_pinned', 'is_locked', 'resolved_at', 'accepted_comment_id', 'last_activity_at',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'is_locked' => 'boolean',
        'resolved_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    protected $attributes = [
        'type' => 'discussion',
        'status' => 'published',
    ];

    protected static function booted(): void
    {
        static::creating(function (DiscussionPost $post) {
            $post->last_activity_at ??= now();
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(ContentLesson::class, 'content_lesson_id', 'content_lesson_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DiscussionComment::class, 'discussion_post_id', 'discussion_post_id');
    }

    public function acceptedComment(): BelongsTo
    {
        return $this->belongsTo(DiscussionComment::class, 'accepted_comment_id', 'discussion_comment_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(DiscussionReport::class, 'discussion_post_id', 'discussion_post_id');
    }

    public function isQuestion(): bool
    {
        return $this->type === 'question';
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }

    public function withinEditWindow(): bool
    {
        return $this->created_at && $this->created_at->gt(now()->subMinutes(self::EDIT_WINDOW_MINUTES));
    }

    public function touchActivity(): void
    {
        $this->forceFill(['last_activity_at' => now()])->saveQuietly();
    }

    /** Full-text-ish search over title and body. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('body', 'like', $like));
    }

    /**
     * Shared list filter: all | unanswered | solved | open (unsolved questions) | locked | hidden | mine.
     */
    public function scopeFilterState(Builder $query, ?string $state, ?User $user = null): Builder
    {
        return match ($state) {
            'unanswered' => $query->whereDoesntHave('comments', fn ($c) => $c->where('status', 'published')),
            'solved' => $query->whereNotNull('resolved_at'),
            'open' => $query->where('type', 'question')->whereNull('resolved_at'),
            'locked' => $query->where('is_locked', true),
            'hidden' => $query->where('status', 'hidden'),
            'mine' => $user ? $query->where('user_id', $user->id) : $query,
            default => $query,
        };
    }
}
