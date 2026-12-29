<?php

namespace App\Http\Resources;

use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** JSON shape of forum threads and replies for the student website / app, with per-user permissions. */
final class DiscussionPresenter
{
    public static function author(?User $user): ?array
    {
        if (! $user) {
            return null;
        }
        $roles = $user->relationLoaded('roles') ? $user->roles->pluck('slug') : $user->roles()->pluck('slug');
        $badge = $roles->intersect(['super-admin', 'admin'])->isNotEmpty() ? 'admin'
            : ($roles->intersect(['instructor', 'teacher', 'course-manager'])->isNotEmpty() ? 'teacher' : null);
        $latin = trim(($user->first_name_latin ?? '').' '.($user->last_name_latin ?? ''));

        return [
            'id' => $user->id,
            'name' => $latin ?: $user->name,
            'avatar_url' => $user->avatar_url,
            'badge' => $badge,
        ];
    }

    public static function summary(DiscussionPost $post, User $viewer): array
    {
        return [
            'id' => $post->discussion_post_id,
            'type' => $post->type,
            'title' => $post->title,
            'excerpt' => \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $post->body), 160),
            'status' => $post->status,
            'is_pinned' => $post->is_pinned,
            'is_locked' => $post->is_locked,
            'is_resolved' => $post->isResolved(),
            'replies_count' => (int) ($post->replies_count ?? $post->comments_count ?? 0),
            'course' => $post->course ? ['id' => $post->course->course_id, 'code' => $post->course->course_code, 'name' => $post->course->course_name] : null,
            'lesson' => $post->lesson ? ['id' => $post->lesson->content_lesson_id, 'title' => $post->lesson->title] : null,
            'author' => self::author($post->author),
            'is_mine' => $post->user_id === $viewer->id,
            'created_at' => $post->created_at?->toIso8601String(),
            'last_activity_at' => ($post->last_activity_at ?? $post->created_at)?->toIso8601String(),
        ];
    }

    public static function detail(DiscussionPost $post, User $viewer): array
    {
        $gate = Gate::forUser($viewer);
        $moderator = $gate->allows('moderate', $post);

        // Moderators see hidden replies (marked); everyone else only published ones.
        $comments = $post->comments->filter(fn (DiscussionComment $c) => $moderator || $c->status === 'published' || $c->user_id === $viewer->id);
        $byId = $comments->keyBy('discussion_comment_id');

        // Two visual levels: top-level replies, each with its answers (deeper answers flattened under the top one).
        $rootOf = function (DiscussionComment $c) use ($byId) {
            $seen = 0;
            while ($c->parent_comment_id && isset($byId[$c->parent_comment_id]) && $seen++ < 50) {
                $c = $byId[$c->parent_comment_id];
            }

            return $c->discussion_comment_id;
        };

        $reactions = \Illuminate\Support\Facades\DB::table('discussion_reactions')->where('type', 'like')
            ->where(fn ($q) => $q->where('discussion_post_id', $post->getKey())
                ->orWhereIn('discussion_comment_id', $comments->pluck('discussion_comment_id')))
            ->get()->groupBy(fn ($r) => $r->discussion_comment_id ?? 0);
        $likes = function ($id) use ($reactions, $viewer) {
            $rows = $reactions->get($id, collect());
            return ['likes' => $rows->count(), 'liked' => $rows->contains('user_id', $viewer->id)];
        };
        $map = fn (DiscussionComment $c) => $likes($c->getKey()) + [
            'id' => $c->discussion_comment_id,
            'parent_id' => $c->parent_comment_id,
            'reply_to' => $c->parent_comment_id && isset($byId[$c->parent_comment_id]) ? self::author($byId[$c->parent_comment_id]->author)['name'] ?? null : null,
            'body' => $c->body,
            'status' => $c->status,
            'is_accepted' => $post->accepted_comment_id === $c->discussion_comment_id,
            'author' => self::author($c->author),
            'is_mine' => $c->user_id === $viewer->id,
            'created_at' => $c->created_at?->toIso8601String(),
            'can' => [
                'edit' => $gate->allows('update', $c),
                'delete' => $gate->allows('delete', $c),
                'report' => $gate->allows('report', $c),
                'moderate' => $moderator,
                'accept' => $post->isQuestion() && $gate->allows('resolve', $post) && $c->status === 'published',
            ],
        ];

        $sorted = $comments->sortBy('created_at');
        $tree = $sorted->filter(fn ($c) => $rootOf($c) === $c->discussion_comment_id)->map(fn ($root) => $map($root) + [
            'replies' => $sorted->filter(fn ($c) => $c->discussion_comment_id !== $root->discussion_comment_id && $rootOf($c) === $root->discussion_comment_id)
                ->map($map)->values()->all(),
        ])->values();

        return self::summary($post, $viewer) + $likes(0) + [
            'body' => $post->body,
            'accepted_comment_id' => $post->accepted_comment_id,
            'resolved_at' => $post->resolved_at?->toIso8601String(),
            'comments' => $tree->all(),
            'can' => [
                'reply' => $gate->allows('reply', $post),
                'edit' => $gate->allows('update', $post),
                'delete' => $gate->allows('delete', $post),
                'report' => $gate->allows('report', $post),
                'resolve' => $gate->allows('resolve', $post),
                'moderate' => $moderator,
            ],
        ];
    }
}
