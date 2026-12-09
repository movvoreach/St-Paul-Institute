<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A reply in a forum thread. parent_comment_id makes it a reply to another comment. */
class DiscussionComment extends Model
{
    use SoftDeletes;

    protected $primaryKey = 'discussion_comment_id';

    protected $fillable = ['discussion_post_id', 'parent_comment_id', 'user_id', 'body', 'image_path', 'status'];

    protected $attributes = [
        'status' => 'published',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(DiscussionPost::class, 'discussion_post_id', 'discussion_post_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_comment_id', 'discussion_comment_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_comment_id', 'discussion_comment_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(DiscussionReport::class, 'discussion_comment_id', 'discussion_comment_id');
    }

    public function withinEditWindow(): bool
    {
        return $this->created_at && $this->created_at->gt(now()->subMinutes(DiscussionPost::EDIT_WINDOW_MINUTES));
    }
}
