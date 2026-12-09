<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\User;
use App\Notifications\CalendarReminder;
use App\Services\CalendarService;
use Illuminate\Console\Command;

/**
 * Bell reminders for what is coming up in each person's own calendar:
 * exams, events, holidays and assignment / quiz deadlines within the reminder window
 * (Settings → "calendar.reminder_days", default 1 day). Each item is reminded once.
 */
class SendCalendarReminders extends Command
{
    protected $signature = 'calendar:send-reminders {--days= : Override the reminder window (days)} {--dry-run : Only count, send nothing}';

    protected $description = 'Notify users about upcoming exams, events and deadlines in their calendar';

    public function handle(CalendarService $calendar): int
    {
        $days = $this->option('days') !== null ? (int) $this->option('days') : (int) Setting::get('calendar.reminder_days', 1);
        if ($days <= 0) {
            $this->info('Reminders are switched off (calendar.reminder_days = 0).');

            return self::SUCCESS;
        }

        $sent = 0;
        $users = User::query()->where(fn ($q) => $q->whereNull('account_status')->orWhere('account_status', User::ACCOUNT_ACTIVE));

        $users->chunkById(100, function ($chunk) use ($calendar, $days, &$sent) {
            foreach ($chunk as $user) {
                if (! $user->hasPermission('calendar.view')) {
                    continue;
                }
                $items = $calendar->items($user, now(), now()->addDays($days))
                    ->reject(fn ($i) => $i['type'] === 'term')
                    ->filter(fn ($i) => \Illuminate\Support\Carbon::parse($i['start'])->gte(now()->startOfDay()));

                foreach ($items as $item) {
                    $key = CalendarReminder::keyFor($item);
                    if ($user->notifications()->where('data', 'like', '%"key":"'.$key.'"%')->exists()) {
                        continue;
                    }
                    if (! $this->option('dry-run')) {
                        $user->notify(new CalendarReminder($item));
                    }
                    $sent++;
                }
            }
        });

        $this->info(($this->option('dry-run') ? 'Would send ' : 'Sent ').$sent.' reminder(s) for the next '.$days.' day(s).');

        return self::SUCCESS;
    }
}
