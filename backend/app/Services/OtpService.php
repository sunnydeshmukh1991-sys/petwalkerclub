<?php

namespace App\Services;

use App\Models\Otp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class OtpService
{
    public static function normalizePhone(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone);
        if (strlen($d) === 12 && str_starts_with($d, '91')) $d = substr($d, 2);
        if (strlen($d) === 11 && str_starts_with($d, '0')) $d = substr($d, 1);
        return $d;
    }

    public static function validPhone(string $phone): bool
    {
        return (bool) preg_match('/^[6-9]\d{9}$/', $phone);
    }

    public static function testMode(): bool
    {
        return Settings::get('otp_test_mode', '1') === '1';
    }

    /** @throws RuntimeException */
    public static function send(string $phone): void
    {
        $key = 'otp:'.$phone;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw new RuntimeException('Too many OTP requests. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' min.');
        }
        RateLimiter::hit($key, 900);

        $code = self::testMode() ? '123456' : (string) random_int(100000, 999999);

        Otp::where('phone', $phone)->delete();
        Otp::create(['phone' => $phone, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(5)]);

        if (self::testMode()) {
            return;
        }

        $auth = Settings::get('msg91_auth_key');
        $tpl = Settings::get('msg91_template_id');
        if (! $auth || ! $tpl) {
            throw new RuntimeException('SMS is not configured yet. Please contact support.');
        }

        $res = Http::timeout(15)->withHeaders(['authkey' => $auth, 'accept' => 'application/json'])
            ->post('https://control.msg91.com/api/v5/otp?'.http_build_query([
                'template_id' => $tpl,
                'mobile' => Settings::get('msg91_country_code', '91').$phone,
                'otp' => $code,
                'otp_expiry' => 5,
            ]));

        if (! $res->successful() || ($res->json('type') === 'error')) {
            Log::warning('MSG91 OTP failed', ['status' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException('Could not send OTP right now. Please try again.');
        }
    }

    public static function verify(string $phone, string $code): bool
    {
        $otp = Otp::where('phone', $phone)->latest()->first();
        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5) return false;
        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');
            return false;
        }
        $otp->delete();
        RateLimiter::clear('otp:'.$phone);
        return true;
    }
}
