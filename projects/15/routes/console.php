<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * The background AI loop: re-run the proactive rule engine and create reminders
 * for accepted suggestions. The interval comes from RULE_SCHEDULE_MINUTES in
 * .env (default 60). Scheduled runs are Pro-only inside the command itself.
 */
$minutes = max(1, (int) config('factory.rule_schedule_minutes'));

$runRules = Schedule::command('afterthought:run-rules')
    ->description('Re-run proactive rules and refresh reminders')
    ->withoutOverlapping();

if ($minutes >= 60) {
    $runRules->hourly();
} else {
    $runRules->cron('*/'.$minutes.' * * * *');
}
