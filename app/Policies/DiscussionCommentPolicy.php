<?php

namespace App\Policies;

use App\Models\DiscussionComment;
use App\Models\User;
use App\Services\DiscussionAccessService;

class DiscussionCommentPolicy
{
    private function access(): DiscussionAccessService
    {
        return app(DiscussionAccessService::class);
    }

    private function moderates(User $user, DiscussionComment $comment): bool
    {
        return $comment->post && $this->access()->canModerate($user, (int) $comment->post->course_id);
    }

    public function update(User $user, DiscussionComment $comment): bool
    {
        return $comment->user_id === $user->id && $comment->withinEditWindow() && ! $comment->post?->is_locked;
    }

    public function delete(User $user, DiscussionComment $comment): bool
    {
        return $this->moderates($user, $comment) || ($comment->user_id === $user->id && $comment->withinEditWindow());
    }

    /** Hide / show a reply. */
    public function moderate(User $user, DiscussionComment $comment): bool
    {
        return $this->moderates($user, $comment);
    }

    public function report(User $user, DiscussionComment $comment): bool
    {
        return $comment->post
            && $this->access()->can($user, 'discussions.report')
            && app(DiscussionPostPolicy::class)->view($user, $comment->post)
            && $comment->status === 'published'
            && $comment->user_id !== $user->id;
    }
}
