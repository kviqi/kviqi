<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// API machines never sync, so their agents' due routines and follow-ups are started here. Needs
// the scheduler (`schedule:run` every minute); without it, nothing else changes.
Schedule::command('kviqi:start-due-api-work')->everyMinute()->withoutOverlapping();

// Send due daily notification digests and sweep any overdue batched notification emails.
Schedule::command('kviqi:send-notification-digests')->everyFifteenMinutes()->withoutOverlapping();

// Delete expired export zips. Starting an export also purges its stack's, so this is optional.
Schedule::command('kviqi:purge-exports')->daily()->withoutOverlapping();
