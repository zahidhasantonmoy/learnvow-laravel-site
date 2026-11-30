<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Billing & subscription lifecycle jobs
Schedule::command('billing:process-subscriptions')->dailyAt('02:00');
Schedule::command('billing:reconcile-manual-payments')->dailyAt('03:00');

// Automated Spatie backups to Cloudflare R2 (daily DB + weekly full files)
Schedule::command('backup:clean')->dailyAt('01:00');
Schedule::command('backup:run --only-db')->dailyAt('01:30');
Schedule::command('backup:run')->weeklyOn(0, '04:00');
