<?php

use App\Services\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:expire', function () {
    $this->info('Expired '.BookingService::expireStale().' bookings.');
})->purpose('Cancel + refund bookings no walker accepted');

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();

Schedule::call(fn () => \App\Services\LiveTracking::prune(90))->daily()->name('tracking:prune');
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::put('pwc_cron_at', now()->toIso8601String(), now()->addDay()))->everyMinute()->name('cron:heartbeat');
