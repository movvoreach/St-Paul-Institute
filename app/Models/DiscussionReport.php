<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone flagged a forum post or comment as inappropriate. */
class DiscussionReport extends Model
{
    public const REASONS = ['spam', 'abuse', 'off_topic', 'other'];

    public const REASON_LABELS = [
        'spam' => 'សារឥតបានការ (Spam)',
        'abuse' => 'ពាក្យសម្ដីមិនសមរម្យ (Abusive)',
        'off_topic' => 'ក្រៅប្រធានបទ (Off-topic)',
        'other' => 'ផ្សេងៗ (Other)',
    ];

    public const STATUSES = ['open', 'resolved', 'dismissed'];

    protected $primaryKey = 'discussion_report_id';

    protected $fillable = [
        'reporter_id', 'discussion_post_id', 'discussion_comment_id', 'target_key', 'reason', 'details',
        'status', 'handled_by', 'handled_at', 'action_taken',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'open',
    ];

    public static function keyFor(DiscussionPost $post, ?DiscussionComment $comment = null): string
    {
        return $comment ? 'comment:'.$comment->discussion_comment_id : 'post:'.$post->discussion_post_id;
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(DiscussionPost::class, 'discussion_post_id', 'discussion_post_id')->withTrashed();
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(DiscussionComment::class, 'discussion_comment_id', 'discussion_comment_id')->withTrashed();
    }

    public function reasonLabel(): string
    {
        return __(self::REASON_LABELS[$this->reason] ?? $this->reason);
    }
}
