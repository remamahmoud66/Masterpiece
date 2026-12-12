<?php

namespace App\Services;

use App\Mail\OrderPlacedMail;
use App\Models\Order;
use App\Support\SendMail;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Stripe Checkout through its REST API (Laravel Http client, no extra package).
 * Stripe does not support JOD, so the amount is charged in USD
 * (1 JOD = 1.41 USD, the fixed peg rate).
 */
class StripeService
{
    private const API = 'https://api.stripe.com/v1';

    private const JOD_TO_USD = 1.41;

    /**
     * Card payment is offered only when it is fully set up.
     * On the live site that also means the webhook secret: without the webhook, a customer who pays and closes
     * the browser would stay "unpaid" and the order could be released and its stock sold again.
     */
    public function isEnabled(): bool
    {
        if (empty(config('services.stripe.secret'))) {
            return false;
        }

        return ! app()->environment('production') || ! empty(config('services.stripe.webhook_secret'));
    }

    public function createCheckout(Order $order): string
    {
        $cents = (int) round($order->total * self::JOD_TO_USD * 100);

        $response = Http::withToken(config('services.stripe.secret'))
            ->asForm()
            ->timeout(20)
            ->post(self::API . '/checkout/sessions', [
                'mode' => 'payment',
                'client_reference_id' => $order->reference,
                'customer_email' => $order->user->email,
                'line_items[0][quantity]' => 1,
                'line_items[0][price_data][currency]' => 'usd',
                'line_items[0][price_data][unit_amount]' => $cents,
                'line_items[0][price_data][product_data][name]' => 'Salla gift ' . $order->reference,
                'line_items[0][price_data][product_data][description]' => $order->total . ' JOD',
                'success_url' => route('payment.success', $order) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payment.cancel', $order),
                // the payment page closes by itself after an hour (Stripe allows 30 minutes to 24 hours),
                // well before salla:release-unpaid gives the stock back (2 hours)
                'expires_at' => now()->addMinutes(60)->timestamp,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Stripe error: ' . $response->json('error.message', 'unknown'));
        }

        $order->update(['stripe_session_id' => $response->json('id'), 'payment_status' => 'pending']);

        return $response->json('url');
    }

    // Ask Stripe directly if the session was paid (never trust the URL alone).
    public function isPaid(string $sessionId): bool
    {
        $response = Http::withToken(config('services.stripe.secret'))
            ->timeout(20)
            ->get(self::API . '/checkout/sessions/' . $sessionId);

        return $response->successful() && $response->json('payment_status') === 'paid';
    }

    /**
     * Check that a webhook really comes from Stripe (header "Stripe-Signature").
     * Stripe signs "timestamp.payload" with HMAC-SHA256 using the webhook secret.
     */
    public function validWebhook(string $payload, ?string $header): bool
    {
        $secret = config('services.stripe.webhook_secret');
        if (! $secret || ! $header) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $piece) {
            [$key, $value] = array_pad(explode('=', trim($piece), 2), 2, null);
            $parts[$key][] = $value;
        }

        $timestamp = (int) ($parts['t'][0] ?? 0);
        if (! $timestamp || abs(time() - $timestamp) > 300) {
            return false; // older than 5 minutes: possible replay
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        foreach ($parts['v1'] ?? [] as $signature) {
            if (hash_equals($expected, (string) $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * If a card order is still waiting, ask Stripe once more. This also covers
     * a customer who paid and closed the browser before coming back to the site.
     */
    public function reconcile(Order $order): void
    {
        if ($order->payment_method !== 'card' || $order->payment_status === 'paid'
            || ! $order->stripe_session_id || ! $this->isEnabled() || $order->status === 'cancelled') {
            return;
        }

        try {
            if ($this->isPaid($order->stripe_session_id)) {
                $this->markPaid($order);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Close the Stripe payment page of an order before it is cancelled or switched to cash,
     * so nobody can pay an order that no longer exists.
     * Returns true when the page is closed and nothing was paid,
     * false when Stripe says it was paid after all (the order is then marked paid, so the team sees "refund due").
     * Throws when Stripe cannot be reached: the caller should refuse and ask to try again.
     */
    public function closeSession(Order $order): bool
    {
        if ($order->payment_method !== 'card' || ! $order->stripe_session_id || empty(config('services.stripe.secret'))) {
            return $order->payment_status !== 'paid';
        }
        if ($order->payment_status === 'paid') {
            return false;
        }

        $url = self::API . '/checkout/sessions/' . $order->stripe_session_id;
        $session = Http::withToken(config('services.stripe.secret'))->timeout(20)->get($url);
        if (! $session->successful()) {
            throw new RuntimeException('Stripe error: ' . $session->json('error.message', 'unknown'));
        }

        // still open: close it. If it was paid at the very same second, Stripe refuses and we look again.
        if ($session->json('status') === 'open') {
            $expired = Http::withToken(config('services.stripe.secret'))->asForm()->timeout(20)->post($url . '/expire');
            if (! $expired->successful()) {
                $session = Http::withToken(config('services.stripe.secret'))->timeout(20)->get($url);
                if (! $session->successful() || $session->json('status') === 'open') {
                    throw new RuntimeException('Stripe error: the payment page could not be closed');
                }
            }
        }

        if ($session->json('payment_status') === 'paid') {
            $this->markPaid($order);

            return false;
        }

        return true;
    }

    /**
     * Give the money of a paid-then-cancelled card order back to the customer's card.
     * The idempotency key makes a double click (or a retry) refund only once.
     */
    public function refund(Order $order): void
    {
        $session = Http::withToken(config('services.stripe.secret'))->timeout(20)
            ->get(self::API . '/checkout/sessions/' . $order->stripe_session_id);
        $intent = $session->json('payment_intent');
        if (! $session->successful() || ! $intent) {
            throw new RuntimeException('Stripe error: ' . $session->json('error.message', 'no payment found for this order'));
        }

        $refund = Http::withToken(config('services.stripe.secret'))->asForm()->timeout(20)
            ->withHeaders(['Idempotency-Key' => 'refund-' . $order->reference])
            ->post(self::API . '/refunds', ['payment_intent' => $intent, 'reason' => 'requested_by_customer']);
        if (! $refund->successful()) {
            throw new RuntimeException('Stripe error: ' . $refund->json('error.message', 'unknown'));
        }
    }

    public function markPaid(Order $order): void
    {
        // One query that only changes an order that is not paid yet: when the webhook and the customer's return
        // arrive at the same moment, only one of them does it (and only one "we have your order" e-mail goes out).
        $changed = Order::whereKey($order->id)->where('payment_status', '!=', 'paid')->update([
            'payment_status' => 'paid',
            'status' => $order->status === 'pending' ? 'confirmed' : $order->status,
        ]);
        $order->refresh();

        if ($changed && $order->status !== 'cancelled') {
            SendMail::later($order->user?->email, new OrderPlacedMail($order));
        }
    }
}
