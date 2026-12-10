<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\User;

/**
 * Course approval workflow:
 *  - submitted: a teacher sent a course for review (to reviewers)
 *  - approved / rejected: the decision (to the teacher who submitted it)
 */
class CourseReviewNotification extends LmsNotification
{
    public function __construct(public string $kind, public Course $course, public ?User $by = null) {}

    protected function payload(object $notifiable): array
    {
        $c = $this->course;
        $name = $c->course_code.' — '.$c->course_name;

        [$title, $body, $icon] = match ($this->kind) {
            'submitted' => ['វគ្គសិក្សារង់ចាំការអនុម័ត (Course submitted)', self::personName($this->by).' បានស្នើសុំអនុម័ត '.$name, 'fa-hourglass-half'],
            'approved' => ['វគ្គសិក្សាត្រូវបានអនុម័ត (Course approved)', $name.' ឥឡូវបើកសម្រាប់និស្សិតហើយ។', 'fa-check-circle'],
            'rejected' => ['វគ្គសិក្សាត្រូវការកែប្រែ (Changes requested)', $name.' — '.($c->review_note ?: 'សូមពិនិត្យមតិយោបល់'), 'fa-times-circle'],
            default => ['វគ្គសិក្សា', $name, 'fa-layer-group'],
        };

        return [
            'kind' => 'course.'.$this->kind,
            'title' => $title,
            'body' => $body,
            'icon' => $icon,
            'key' => 'course.'.$this->kind.':'.$c->course_id.':'.now()->timestamp,
            'url' => $this->kind === 'submitted' ? route('courses.index', ['approval' => 'pending']) : route('courses.edit', $c),
            'portal' => null,
            'course_id' => $c->course_id,
        ];
    }
}
