<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// REM-17. A server needs one cron entry for this. See "Going live" in docs/architecture.md.
Schedule::command('medspoint:send-reminders')->everyFiveMinutes()->withoutOverlapping(15);
