<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bell reminders for upcoming exams, events and deadlines (needs `php artisan schedule:run` every minute via Task Scheduler / cron).
Illuminate\Support\Facades\Schedule::command('calendar:send-reminders')->dailyAt('07:00')->withoutOverlapping();
