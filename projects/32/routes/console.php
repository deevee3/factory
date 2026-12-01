<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * The PRD's scheduled half of the loop: every 15 minutes, fetch the active
 * targets owned by Pilot accounts and run their rules. Point cron at
 * `php artisan schedule:run` on the iMac.
 */
Schedule::command('app32:run-checks')->everyFifteenMinutes();
