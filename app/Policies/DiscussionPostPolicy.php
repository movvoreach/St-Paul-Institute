<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\DiscussionPost;
use App\Models\User;
use App\Services\DiscussionAccessService;

/**
 * Forum threads. Admins moderate every course, teachers their assigned courses,
 * students take part in the courses they are enrolled in.
 */
class DiscussionPostPolicy
{
    private function access(): DiscussionAccessService
    {
        return app(DiscussionAccessService::class);
    }

    public function viewAny(User $user): bool
    {
        return $this->access()->can($user, 'discussions.view');
    }

    public function view(User $user, DiscussionPost $post): bool
    {
        $a = $this->access();
        if (! $a->canRead($user, (int) $post->course_id)) {
            return false;
        }

        return $post->status === 'published' || $post->user_id === $user->id || $a->canModerate($user, (int) $post->course_id);
    }

    public function create(User $user, Course $course): bool
    {
        $a = $this->access();

        return $a->can($user, 'discussions.create') && $a->canRead($user, (int) $course->course_id) && ! $course->isArchived();
    }

    public function reply(User $user, DiscussionPost $post): bool
    {
        $a = $this->access();
        if (! $a->can($user, 'discussions.reply') || ! $this->view($user, $post)) {
            return false;
        }
        $moderator = $a->canModerate($user, (int) $post->course_id);

        return $moderator || ($post->status === 'published' && ! $post->is_locked);
    }

    /** Authors may fix their own thread for a short while, unless it was locked. */
    public function update(User $user, DiscussionPost $post): bool
    {
        return $post->user_id === $user->id && $post->withinEditWindow() && ! $post->is_locked;
    }

    public function delete(User $user, DiscussionPost $post): bool
    {
        return $this->moderate($user, $post) || ($post->user_id === $user->id && $post->withinEditWindow());
    }

    /** Pin, lock, hide, delete anything, handle reports. */
    public function moderate(User $user, DiscussionPost $post): bool
    {
        return $this->access()->canModerate($user, (int) $post->course_id);
    }

    /** Mark a question solved / choose the best answer: its author or a moderator. */
    public function resolve(User $user, DiscussionPost $post): bool
    {
        return $post->isQuestion() && ($post->user_id === $user->id || $this->moderate($user, $post));
    }

    public function report(User $user, DiscussionPost $post): bool
    {
        return $this->access()->can($user, 'discussions.report') && $this->view($user, $post) && $post->user_id !== $user->id;
    }
}
