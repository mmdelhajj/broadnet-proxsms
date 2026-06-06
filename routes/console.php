<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduler health: record every run so admins can monitor the scheduler.
$record = function (string $command, string $status) {
    try {
        \App\Models\TaskRun::create(['command' => $command, 'status' => $status, 'ran_at' => now()]);
    } catch (\Throwable) {
        // monitoring must never break the scheduler
    }
};

// Scheduler (run `php artisan schedule:work` in dev, or a system cron in prod).
Schedule::command('campaigns:dispatch-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->onSuccess(fn () => $record('campaigns:dispatch-scheduled', 'success'))
    ->onFailure(fn () => $record('campaigns:dispatch-scheduled', 'failed'));

// Fire date-triggered automations (birthdays/events) once a day.
Schedule::command('automations:run')->dailyAt('08:00')->withoutOverlapping()
    ->onSuccess(fn () => $record('automations:run', 'success'))
    ->onFailure(fn () => $record('automations:run', 'failed'));

// Process recurring subscription renewals daily.
Schedule::command('subscriptions:renew')->dailyAt('02:00')->withoutOverlapping()
    ->onSuccess(fn () => $record('subscriptions:renew', 'success'))
    ->onFailure(fn () => $record('subscriptions:renew', 'failed'));

// Process drip-campaign steps every minute.
Schedule::command('drips:process')->everyMinute()->withoutOverlapping()
    ->onSuccess(fn () => $record('drips:process', 'success'))
    ->onFailure(fn () => $record('drips:process', 'failed'));
