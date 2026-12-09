<?php

namespace App\Notifications;

use Illuminate\Support\Carbon;

/** "Coming up" reminder for a calendar item (exam, event, holiday, assignment / quiz deadline). */
class CalendarReminder extends LmsNotification
{
    /** @param  array  $item  one row from CalendarService::items() */
    public function __construct(public array $item) {}

    public static function keyFor(array $item): string
    {
        return 'calendar.reminder:'.$item['id'].':'.substr((string) $item['start'], 0, 10);
    }

    protected function payload(object $notifiable): array
    {
        $i = $this->item;
        $start = Carbon::parse($i['start']);
        $when = $i['all_day'] ? $start->format('d/m/Y') : $start->format('d/m/Y H:i');

        return [
            'kind' => 'calendar.reminder',
            'title' => 'រំលឹក៖ '.$i['title'],
            'body' => $i['type_label'].' · '.$when.($i['course'] ? ' · '.$i['course']['code'] : '').' ('.$start->diffForHumans().')',
            'icon' => $i['icon'] ?? 'fa-calendar-alt',
            'key' => self::keyFor($i),
            'url' => $i['url'] ?? route('calendar.index'),
            'portal' => $i['portal'] ?? '/student/calendar',
        ];
    }
}
