<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Scheduled tasks. Locally: `php artisan schedule:work`. In production: one cron entry running
 * `php artisan schedule:run` every minute.
 */
Schedule::command('bookings:send-reminders')->hourly()->withoutOverlapping();
