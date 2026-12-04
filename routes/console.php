<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cold email outreach: one batch every 5 minutes. The admin switch decides whether anything is sent.
// Server cron needed once:  * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('cold-email:send')
    ->everyFiveMinutes()
    ->withoutOverlapping();
