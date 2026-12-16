<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/**
 * Cron without cPanel: an outside pinger (e.g. cron-job.org) opens
 * /cron/{token} every minute and this runs the Laravel scheduler.
 */
class CronController extends Controller
{
    public static function token(): string
    {
        $t = Setting::get('cron_token');
        if (! $t) {
            $t = Str::random(40);
            Setting::put('cron_token', $t);
        }
        return $t;
    }

    public static function url(): string
    {
        return route('cron.run', self::token());
    }

    public function __invoke(string $token)
    {
        abort_unless(hash_equals(self::token(), $token), 404);
        @set_time_limit(55);
        Artisan::call('schedule:run');
        return response('OK '.now()->toIso8601String(), 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }

    /** Backup: if no cron has run for 3 minutes, expire stale bookings after a normal page visit. */
    public static function fallback(): void
    {
        try {
            $last = cache('pwc_cron_at');
            if ($last && now()->subMinutes(3)->lt($last)) return;
            if (! cache()->add('pwc_fallback_lock', 1, 60)) return;
            app()->terminating(function () {
                try { \App\Services\BookingService::expireStale(); } catch (\Throwable) {}
            });
        } catch (\Throwable) {}
    }
}
