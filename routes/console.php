<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Requires the server cron: * * * * * php artisan schedule:run
// Online payments first, so an order paid on MoPay is confirmed before its hold runs out.
Schedule::command('payments:check-pending')->everyTwoMinutes()->withoutOverlapping();
Schedule::command('orders:release-expired')->everyFiveMinutes()->withoutOverlapping();

// Shared hosting has no always-on queue worker, so the every-minute cron works through the queue:
// outgoing emails and fetching received ones.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
