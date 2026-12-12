<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\StripeService;
use Illuminate\Http\Request;

/**
 * POST /api/stripe/webhook — Stripe calls this when a payment finishes,
 * even if the customer closed the browser. The signature is checked first.
 */
class StripeWebhookController extends Controller
{
    public function handle(Request $request, StripeService $stripe)
    {
        $payload = $request->getContent();

        if (! $stripe->validWebhook($payload, $request->header('Stripe-Signature'))) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);
        $type = $event['type'] ?? '';
        $session = $event['data']['object'] ?? [];

        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)
            && ($session['payment_status'] ?? '') === 'paid') {
            $order = Order::where('stripe_session_id', $session['id'] ?? '')
                ->orWhere('reference', $session['client_reference_id'] ?? '')
                ->first();

            if ($order && $order->payment_status !== 'paid') {
                $stripe->markPaid($order);
            }
        }

        if ($type === 'checkout.session.expired') {
            Order::where('stripe_session_id', $session['id'] ?? '')
                ->where('payment_status', 'pending')
                ->update(['payment_status' => 'failed']);
        }

        return response()->json(['received' => true]);
    }
}
