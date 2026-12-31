<?php

use App\Models\OtpCode;
use App\Models\SmsOutbox;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$tz = 'Asia/Dhaka';

// Billing & subscription lifecycle jobs (Bangladesh Standard Time)
Schedule::command('billing:process-subscriptions')->dailyAt('02:00')->timezone($tz)->withoutOverlapping();
Schedule::command('billing:reconcile-manual-payments')->dailyAt('03:00')->timezone($tz)->withoutOverlapping();

// Catalogue health: a catalogue where nothing is sellable sells nothing, and every book
// in it is individually valid, so only an aggregate check catches it.
Schedule::command('learnvow:catalog-health')->dailyAt('03:30')->timezone($tz)->withoutOverlapping();

// Monthly subscription author pool settlement (creates reviewable pending rows)
Schedule::command('author:settle-subscription-pool')->monthlyOn(1, '04:30')->timezone($tz)->withoutOverlapping();

// Nightly AI bot, comments, orders & revenue digest to owner on Telegram
Schedule::command('bot:send-daily-digest')->dailyAt('22:05')->timezone($tz)->withoutOverlapping();

// Daily cleanup of expired OTPs and old completed SMS outbox records
Schedule::call(function (): void {
    OtpCode::query()->where('expires_at', '<', now()->subDay())->delete();
    SmsOutbox::query()
        ->whereIn('status', ['sent', 'failed', 'expired', 'cancelled'])
        ->where('updated_at', '<', now()->subDays(30))
        ->delete();
})->name('learnvow:prune-otp-and-outbox')->dailyAt('03:45')->timezone($tz)->withoutOverlapping();

// Automated Spatie backups to Cloudflare R2 (daily DB + health monitor + weekly full files)
Schedule::command('backup:clean')->dailyAt('01:00')->timezone($tz)->withoutOverlapping();
Schedule::command('backup:run --only-db')->dailyAt('01:30')->timezone($tz)->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('01:45')->timezone($tz)->withoutOverlapping();
Schedule::command('backup:run')->weeklyOn(0, '04:00')->timezone($tz)->withoutOverlapping();
