<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use App\Models\DiscussionReport;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\DiscussionNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Forum actions shared by the web admin and the API, including who gets notified. */
class DiscussionService
{
    public const MODERATION_ACTIONS = ['pin', 'unpin', 'lock', 'unlock', 'hide', 'publish'];

    public function createPost(User $author, Course $course, array $data): DiscussionPost
    {
        $post = DB::transaction(fn () => DiscussionPost::create([
            'course_id' => $course->course_id,
            'content_lesson_id' => $data['content_lesson_id'] ?? null,
            'user_id' => $author->id,
            'type' => $data['type'] ?? 'discussion',
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'status' => 'published',
        ]));

        if ($post->isQuestion()) {
            $this->notify($this->courseTeachers($course)->reject(fn (User $u) => $u->id === $author->id),
                new DiscussionNotification('question', $post->load('course', 'author')));
        }

        return $post;
    }

    public function reply(User $author, DiscussionPost $post, string $body, ?int $parentId = null): DiscussionComment
    {
        $comment = DB::transaction(function () use ($author, $post, $body, $parentId) {
            $comment = $post->comments()->create([
                'user_id' => $author->id,
                'parent_comment_id' => $parentId,
                'body' => trim($body),
                'status' => 'published',
            ]);
            $post->touchActivity();

            return $comment;
        });

        // The thread's author and the person being answered, never the writer themself.
        $comment->load('author', 'parent.author');
        $recipients = collect([$post->author, $comment->parent?->author])
            ->filter()->unique('id')->reject(fn (User $u) => $u->id === $author->id);
        $this->notify($recipients, new DiscussionNotification('reply', $post->loadMissing('course'), $comment));

        return $comment;
    }

    public function moderate(User $by, DiscussionPost $post, string $action): void
    {
        $changes = match ($action) {
            'pin' => ['is_pinned' => true],
            'unpin' => ['is_pinned' => false],
            'lock' => ['is_locked' => true],
            'unlock' => ['is_locked' => false],
            'hide' => ['status' => 'hidden'],
            'publish' => ['status' => 'published'],
        };
        $old = $post->only(array_keys($changes));
        $post->update($changes);
        AuditLog::record('discussion.'.$action, $post, "{$action} \"{$post->title}\"", $old, $changes, $by);
    }

    /** Choose the best answer (or clear it with null) and mark the question solved. */
    public function resolve(User $by, DiscussionPost $post, ?DiscussionComment $answer, bool $solved = true): void
    {
        $post->update([
            'accepted_comment_id' => $answer?->discussion_comment_id,
            'resolved_at' => $solved ? ($post->resolved_at ?? now()) : null,
        ]);

        if ($answer && $answer->user_id !== $by->id && $answer->author) {
            $this->notify(collect([$answer->author]), new DiscussionNotification('accepted', $post->loadMissing('course'), $answer));
        }
    }

    public function setCommentStatus(User $by, DiscussionComment $comment, string $status): void
    {
        $old = $comment->status;
        $comment->update(['status' => $status]);
        AuditLog::record('discussion.comment_'.$status, $comment, 'Reply '.$status, ['status' => $old], ['status' => $status], $by);
    }

    public function deleteComment(User $by, DiscussionComment $comment): void
    {
        DB::transaction(function () use ($by, $comment) {
            $post = $comment->post;
            if ($post && $post->accepted_comment_id === $comment->discussion_comment_id) {
                $post->update(['accepted_comment_id' => null]);
            }
            $comment->replies()->update(['parent_comment_id' => null]); // keep the answers to it
            $comment->delete();
            AuditLog::record('discussion.comment_deleted', $comment, 'Deleted reply', ['body' => \Illuminate\Support\Str::limit($comment->body, 200)], null, $by);
        });
    }

    public function deletePost(User $by, DiscussionPost $post): void
    {
        DB::transaction(function () use ($by, $post) {
            $post->comments()->delete();
            $post->delete();
            AuditLog::record('discussion.deleted', $post, "Deleted \"{$post->title}\"", null, null, $by);
        });
    }

    /** One report per person per item; returns null when they already reported it. */
    public function report(User $reporter, DiscussionPost $post, ?DiscussionComment $comment, string $reason, ?string $details): ?DiscussionReport
    {
        $key = DiscussionReport::keyFor($post, $comment);
        if (DiscussionReport::where('reporter_id', $reporter->id)->where('target_key', $key)->exists()) {
            return null;
        }

        $report = DiscussionReport::create([
            'reporter_id' => $reporter->id,
            'discussion_post_id' => $post->discussion_post_id,
            'discussion_comment_id' => $comment?->discussion_comment_id,
            'target_key' => $key,
            'reason' => $reason,
            'details' => $details,
        ]);

        $moderators = $this->courseTeachers($post->course)->merge($this->admins())
            ->unique('id')->reject(fn (User $u) => $u->id === $reporter->id);
        $this->notify($moderators, new DiscussionNotification('report', $post->loadMissing('course'), $comment, $report));

        return $report;
    }

    /** Close a report: hide or delete the content, or dismiss the report. */
    public function handleReport(User $by, DiscussionReport $report, string $action): void
    {
        DB::transaction(function () use ($by, $report, $action) {
            $target = $report->comment ?? $report->post;
            if ($action === 'hide' && $target && ! $target->trashed()) {
                $target instanceof DiscussionComment
                    ? $this->setCommentStatus($by, $target, 'hidden')
                    : $this->moderate($by, $target, 'hide');
            }
            if ($action === 'delete' && $target && ! $target->trashed()) {
                $target instanceof DiscussionComment ? $this->deleteComment($by, $target) : $this->deletePost($by, $target);
            }

            // Every open report on the same item is closed together.
            DiscussionReport::where('target_key', $report->target_key)->where('status', 'open')->update([
                'status' => $action === 'dismiss' ? 'dismissed' : 'resolved',
                'handled_by' => $by->id,
                'handled_at' => now(),
                'action_taken' => $action === 'dismiss' ? 'none' : ($action === 'hide' ? 'hidden' : 'deleted'),
            ]);
            AuditLog::record('discussion.report_'.$action, $report, "Report {$report->target_key}: {$action}", null, null, $by);
        });
    }

    /** Login accounts of the teachers assigned to the course. */
    public function courseTeachers(?Course $course): Collection
    {
        if (! $course) {
            return collect();
        }
        $emails = Teacher::whereIn('teacher_id', DB::table('course_teacher')->where('course_id', $course->course_id)->pluck('teacher_id'))
            ->whereNotNull('email')->pluck('email');

        return User::whereIn('email', $emails)->get();
    }

    private function admins(): Collection
    {
        $roleIds = Role::whereIn('slug', ['super-admin', 'admin'])->pluck('id');

        return User::whereIn('id', DB::table('user_roles')->whereIn('role_id', $roleIds)->pluck('user_id'))->get();
    }

    private function notify(Collection $users, DiscussionNotification $notification): void
    {
        $users = $users->filter(fn (User $u) => $u->isActiveAccount())->values();
        if ($users->isNotEmpty()) {
            Notification::send($users, $notification);
        }
    }
}
