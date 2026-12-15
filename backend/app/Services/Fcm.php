<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Firebase Cloud Messaging HTTP v1 using the service account pasted in admin. */
class Fcm
{
    protected static function serviceAccount(): ?array
    {
        $json = Settings::get('firebase_service_account');
        $sa = $json ? json_decode($json, true) : null;
        return (is_array($sa) && isset($sa['client_email'], $sa['private_key'])) ? $sa : null;
    }

    public static function configured(): bool
    {
        return self::serviceAccount() !== null;
    }

    protected static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    protected static function accessToken(): ?string
    {
        $sa = self::serviceAccount();
        if (! $sa) return null;
        return Cache::remember('fcm.token.'.md5($sa['client_email']), 3000, function () use ($sa) {
            $now = time();
            $header = self::b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = self::b64(json_encode([
                'iss' => $sa['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now, 'exp' => $now + 3600,
            ]));
            $sig = '';
            if (! openssl_sign($header.'.'.$claims, $sig, $sa['private_key'], 'sha256WithRSAEncryption')) return null;
            $res = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $header.'.'.$claims.'.'.self::b64($sig),
            ]);
            return $res->json('access_token');
        });
    }

    public static function send(?string $token, string $title, string $body, array $data = []): bool
    {
        if (! $token) return false;
        try {
            $sa = self::serviceAccount();
            $access = self::accessToken();
            if (! $sa || ! $access) return false;
            $project = Settings::get('firebase_project_id') ?: ($sa['project_id'] ?? null);
            $res = Http::withToken($access)->timeout(10)->post("https://fcm.googleapis.com/v1/projects/{$project}/messages:send", [
                'message' => [
                    'token' => $token,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => array_map('strval', $data),
                    'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'bookings', 'sound' => 'default']],
                    'webpush' => ['fcm_options' => ['link' => $data['url'] ?? url('/')]],
                ],
            ]);
            if (! $res->successful()) Log::info('FCM send failed', ['body' => $res->body()]);
            return $res->successful();
        } catch (\Throwable $e) {
            Log::warning('FCM error: '.$e->getMessage());
            return false;
        }
    }
}
