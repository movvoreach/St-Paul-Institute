<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * In-app notification shown in the bell (web admin and student website).
 * Sent straight away (not queued) so it works without a queue worker.
 *
 * Every notification stores:
 *   kind, title, body, icon, key (for de-duplication),
 *   url    → web-admin link (staff)
 *   portal → student-website path (students)
 */
abstract class LmsNotification extends Notification
{
    /** @return array{kind:string,title:string,body:string,icon:string,key:?string,url:?string,portal:?string} */
    abstract protected function payload(object $notifiable): array;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $data = $this->payload($notifiable) + ['key' => null, 'url' => null, 'portal' => null, 'icon' => 'fa-bell'];
        $data['link'] = $notifiable instanceof User && $notifiable->isStaff() ? $data['url'] : $data['portal'];

        return $data;
    }

    protected static function personName(?User $user): string
    {
        if (! $user) {
            return 'Someone';
        }
        $latin = trim(($user->first_name_latin ?? '').' '.($user->last_name_latin ?? ''));

        return $latin ?: (string) $user->name;
    }
}
