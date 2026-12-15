<?php

namespace App\Services;

use App\Models\Setting;

/**
 * All admin-editable settings. Secrets are stored encrypted (APP_KEY) in the DB.
 */
class Settings
{
    public const GROUPS = [
        'general' => [
            'title' => 'General',
            'fields' => [
                'site_name' => ['label' => 'Site name', 'default' => 'Pet Walker Club'],
                'support_phone' => ['label' => 'Support phone'],
                'support_email' => ['label' => 'Support email'],
                'currency_symbol' => ['label' => 'Currency symbol', 'default' => '₹'],
                'timezone' => ['label' => 'Timezone', 'default' => 'Asia/Kolkata'],
            ],
        ],
        'pricing' => [
            'title' => 'Pricing & rules',
            'fields' => [
                'default_hourly_rate' => ['label' => 'Default price per hour', 'type' => 'number', 'default' => '299'],
                'platform_commission_pct' => ['label' => 'Platform commission (%)', 'type' => 'number', 'default' => '20'],
                'tax_pct' => ['label' => 'Tax / GST on total (%)', 'type' => 'number', 'default' => '0'],
                'min_hours' => ['label' => 'Minimum hours per booking', 'type' => 'number', 'default' => '1'],
                'max_hours' => ['label' => 'Maximum hours per booking', 'type' => 'number', 'default' => '8'],
                'instant_lead_minutes' => ['label' => 'Instant booking: walker arrives within (minutes)', 'type' => 'number', 'default' => '30'],
                'schedule_days_ahead' => ['label' => 'Allow scheduling up to (days ahead)', 'type' => 'number', 'default' => '14'],
                'free_cancel_hours' => ['label' => 'Free cancellation until (hours before start)', 'type' => 'number', 'default' => '2'],
                'late_cancel_fee_pct' => ['label' => 'Late cancellation fee (%)', 'type' => 'number', 'default' => '20'],
                'search_timeout_minutes' => ['label' => 'Auto-cancel and refund if no walker accepts in (minutes)', 'type' => 'number', 'default' => '20'],
            ],
        ],
        'cashfree' => [
            'title' => 'Cashfree payments',
            'fields' => [
                'cashfree_mode' => ['label' => 'Mode', 'type' => 'select', 'options' => ['sandbox' => 'Sandbox (test)', 'production' => 'Production (live)'], 'default' => 'sandbox'],
                'cashfree_app_id' => ['label' => 'App ID (x-client-id)', 'secret' => true],
                'cashfree_secret_key' => ['label' => 'Secret key (x-client-secret)', 'secret' => true],
                'cashfree_api_version' => ['label' => 'API version', 'default' => '2025-01-01'],
            ],
        ],
        'msg91' => [
            'title' => 'MSG91 OTP',
            'fields' => [
                'msg91_auth_key' => ['label' => 'Auth key', 'secret' => true],
                'msg91_template_id' => ['label' => 'OTP template ID (DLT approved)'],
                'msg91_country_code' => ['label' => 'Country code', 'default' => '91'],
                'otp_test_mode' => ['label' => 'Test mode (OTP 123456, no SMS sent). Turn OFF before launch!', 'type' => 'select', 'options' => ['1' => 'On', '0' => 'Off'], 'default' => '1'],
            ],
        ],
        'maps' => [
            'title' => 'Google Maps',
            'fields' => [
                'google_maps_key' => ['label' => 'Maps JavaScript / Places API key', 'secret' => true],
                'default_map_lat' => ['label' => 'Default map latitude', 'default' => '19.0760'],
                'default_map_lng' => ['label' => 'Default map longitude', 'default' => '72.8777'],
            ],
        ],
        'firebase' => [
            'title' => 'Firebase (push notifications)',
            'fields' => [
                'firebase_project_id' => ['label' => 'Project ID'],
                'firebase_service_account' => ['label' => 'Service account JSON (paste whole file)', 'type' => 'textarea', 'secret' => true],
                'firebase_web_config' => ['label' => 'Web app config JSON (apiKey, authDomain, projectId, messagingSenderId, appId)', 'type' => 'textarea'],
                'firebase_vapid_key' => ['label' => 'Web push certificate key (VAPID)'],
            ],
        ],
    ];

    public static function field(string $key): ?array
    {
        foreach (self::GROUPS as $g) {
            if (isset($g['fields'][$key])) return $g['fields'][$key];
        }
        return null;
    }

    public static function get(string $key, $default = null)
    {
        $f = self::field($key);
        return Setting::get($key, $default ?? ($f['default'] ?? null));
    }

    public static function num(string $key): float
    {
        return (float) (self::get($key) ?? 0);
    }

    public static function money(float $v): string
    {
        return self::get('currency_symbol', '₹').number_format($v, fmod($v, 1) == 0.0 ? 0 : 2);
    }
}
