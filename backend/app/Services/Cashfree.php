<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class Cashfree
{
    public static function configured(): bool
    {
        return (bool) (Settings::get('cashfree_app_id') && Settings::get('cashfree_secret_key'));
    }

    public static function mode(): string
    {
        return Settings::get('cashfree_mode', 'sandbox') === 'production' ? 'production' : 'sandbox';
    }

    protected static function base(): string
    {
        return self::mode() === 'production' ? 'https://api.cashfree.com/pg' : 'https://sandbox.cashfree.com/pg';
    }

    protected static function http(): PendingRequest
    {
        if (! self::configured()) throw new RuntimeException('Payments are not configured yet. Please contact support.');
        return Http::timeout(20)->acceptJson()->withHeaders([
            'x-client-id' => Settings::get('cashfree_app_id'),
            'x-client-secret' => Settings::get('cashfree_secret_key'),
            'x-api-version' => Settings::get('cashfree_api_version', '2025-01-01'),
        ]);
    }

    /**
     * Cashfree rejects amounts with more than 2 decimals. Some hosts ship php.ini with
     * serialize_precision=17, which makes json_encode(116.82) send 116.81999999999999.
     */
    public static function amount($value): float
    {
        ini_set('serialize_precision', '-1');
        return (float) number_format((float) $value, 2, '.', '');
    }

    public static function createOrder(Booking $booking, string $returnUrl): Payment
    {
        if ((float) $booking->total < 1) throw new RuntimeException('Booking amount must be at least ₹1. Please contact support.');
        $orderId = 'PWC_'.$booking->code.'_'.Str::upper(Str::random(5));
        $owner = $booking->owner;
        $body = [
            'order_id' => $orderId,
            'order_amount' => self::amount($booking->total),
            'order_currency' => 'INR',
            'customer_details' => [
                'customer_id' => 'user_'.$owner->id,
                'customer_phone' => $owner->phone,
                'customer_name' => $owner->name ?: 'Pet Parent',
            ] + ($owner->email ? ['customer_email' => $owner->email] : []),
            'order_meta' => [
                'return_url' => $returnUrl.(str_contains($returnUrl, '?') ? '&' : '?').'order_id='.$orderId,
            ] + (str_starts_with(config('app.url'), 'https://') ? ['notify_url' => route('cashfree.webhook')] : []),
            'order_note' => 'Pet walk '.$booking->code,
        ];

        $res = self::http()->withHeaders(['x-idempotency-key' => (string) Str::uuid()])->post(self::base().'/orders', $body);
        if (! $res->successful() || ! $res->json('payment_session_id')) {
            Log::error('Cashfree create order failed', ['body' => $res->body()]);
            throw new RuntimeException('Could not start payment: '.($res->json('message') ?? 'gateway error'));
        }

        return Payment::create([
            'booking_id' => $booking->id,
            'order_id' => $orderId,
            'cf_order_id' => (string) $res->json('cf_order_id'),
            'payment_session_id' => $res->json('payment_session_id'),
            'amount' => $booking->total,
            'status' => 'created',
        ]);
    }

    /** Asks Cashfree for the real order state (never trust the browser redirect). */
    public static function fetchStatus(Payment $payment): string
    {
        $res = self::http()->get(self::base().'/orders/'.$payment->order_id);
        if (! $res->successful()) return 'UNKNOWN';
        $status = (string) $res->json('order_status');
        if ($status === 'PAID') {
            $p = self::http()->get(self::base().'/orders/'.$payment->order_id.'/payments');
            $success = collect($p->json() ?: [])->firstWhere('payment_status', 'SUCCESS');
            $payment->forceFill([
                'cf_payment_id' => $success['cf_payment_id'] ?? $payment->cf_payment_id,
                'method' => $success['payment_group'] ?? $payment->method,
            ])->save();
        }
        return $status;
    }

    public static function refund(Payment $payment, float $amount, string $note = 'Booking cancelled'): ?string
    {
        if ($amount <= 0) return null;
        $refundId = 'RF_'.$payment->id.'_'.Str::upper(Str::random(5));
        $res = self::http()->post(self::base().'/orders/'.$payment->order_id.'/refunds', [
            'refund_amount' => self::amount($amount),
            'refund_id' => $refundId,
            'refund_note' => Str::limit($note, 90, ''),
        ]);
        if (! $res->successful()) {
            Log::error('Cashfree refund failed', ['body' => $res->body()]);
            throw new RuntimeException('Refund failed: '.($res->json('message') ?? 'gateway error'));
        }
        return $refundId;
    }

    public static function verifyWebhook(string $raw, ?string $timestamp, ?string $signature): bool
    {
        if (! $timestamp || ! $signature || ! self::configured()) return false;
        $expected = base64_encode(hash_hmac('sha256', $timestamp.$raw, Settings::get('cashfree_secret_key'), true));
        return hash_equals($expected, $signature);
    }

    public static function jsMode(): string
    {
        return self::mode() === 'production' ? 'production' : 'sandbox';
    }
}
