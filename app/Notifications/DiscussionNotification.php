<?php

namespace App\Notifications;

use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use App\Models\DiscussionReport;
use Illuminate\Support\Str;

/**
 * Forum events:
 *  - reply:     someone replied to your thread or to your reply
 *  - question:  a student asked a question in a course you teach
 *  - report:    something was reported in a course you moderate
 *  - accepted:  your reply was chosen as the best answer
 */
class DiscussionNotification extends LmsNotification
{
    public function __construct(
        public string $kind,
        public DiscussionPost $post,
        public ?DiscussionComment $comment = null,
        public ?DiscussionReport $report = null,
    ) {}

    protected function payload(object $notifiable): array
    {
        $post = $this->post;
        $course = $post->course?->course_code;
        $title = Str::limit((string) $post->title, 60);
        $anchor = $this->comment ? '#comment-'.$this->comment->discussion_comment_id : '';

        [$heading, $body, $icon] = match ($this->kind) {
            'reply' => [
                'មានការឆ្លើយតបថ្មី (New reply)',
                self::personName($this->comment?->author).' បានឆ្លើយក្នុង "'.$title.'": '.Str::limit((string) $this->comment?->body, 80),
                'fa-reply',
            ],
            'question' => [
                'សំណួរថ្មីក្នុង '.$course.' (New question)',
                self::personName($post->author).' បានសួរ៖ "'.$title.'"',
                'fa-question-circle',
            ],
            'report' => [
                'មានការរាយការណ៍ខ្លឹមសារ (Content reported)',
                'ក្នុង "'.$title.'" — '.($this->report?->reasonLabel() ?? ''),
                'fa-flag',
            ],
            'accepted' => [
                'ចម្លើយរបស់អ្នកត្រូវបានជ្រើសរើស (Best answer)',
                'ចម្លើយរបស់អ្នកក្នុង "'.$title.'" ត្រូវបានសម្គាល់ថាល្អបំផុត។',
                'fa-check-circle',
            ],
            default => ['វេទិកាពិភាក្សា', $title, 'fa-comments'],
        };

        return [
            'kind' => 'discussion.'.$this->kind,
            'title' => $heading,
            'body' => $body,
            'icon' => $icon,
            'key' => 'discussion.'.$this->kind.':'.($this->report?->discussion_report_id ?? $this->comment?->discussion_comment_id ?? $post->discussion_post_id),
            'url' => $this->kind === 'report'
                ? route('discussions.reports')
                : route('discussions.show', $post).$anchor,
            'portal' => '/student/discussions/'.$post->discussion_post_id.$anchor,
            'course_id' => $post->course_id,
            'discussion_post_id' => $post->discussion_post_id,
        ];
    }
}
