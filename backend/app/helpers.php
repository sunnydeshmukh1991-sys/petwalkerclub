<?php

use App\Services\Settings;

if (! function_exists('local_time')) {
    /** Format a UTC datetime in the admin-configured timezone. */
    function local_time($dt, string $format = 'D, d M · h:i A'): string
    {
        if (! $dt) return '—';
        return \Illuminate\Support\Carbon::parse($dt)->timezone(Settings::get('timezone', 'Asia/Kolkata'))->format($format);
    }
}

if (! function_exists('money')) {
    function money($v): string
    {
        return Settings::money((float) $v);
    }
}
