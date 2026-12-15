<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BookingService;
use App\Services\Cashfree;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function cashfree(Request $request)
    {
        $raw = $request->getContent();
        if (! Cashfree::verifyWebhook($raw, $request->header('x-webhook-timestamp'), $request->header('x-webhook-signature'))) {
            Log::warning('Cashfree webhook: bad signature');
            return response()->json(['ok' => false], 400);
        }
        $orderId = data_get($request->json()->all(), 'data.order.order_id');
        $payment = $orderId ? Payment::where('order_id', $orderId)->first() : null;
        if ($payment && $payment->booking->payment_status !== 'paid' && Cashfree::fetchStatus($payment) === 'PAID') {
            BookingService::markPaid($payment->booking);
        }
        return response()->json(['ok' => true]);
    }
}
