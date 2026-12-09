<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use App\Services\CalendarService;

/** Calendar events: everyone with calendar.view sees what is meant for them; calendar.manage edits. */
class AcademicEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('calendar.view');
    }

    public function view(User $user, Event $event): bool
    {
        return $this->viewAny($user) && app(CalendarService::class)->canSeeEvent($user, $event);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('calendar.manage');
    }

    public function update(User $user, Event $event): bool
    {
        return $user->hasPermission('calendar.manage');
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->hasPermission('calendar.manage');
    }
}
