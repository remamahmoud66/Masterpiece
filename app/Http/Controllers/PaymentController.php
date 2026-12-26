<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\StripeService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private StripeService $stripe) {}

    // Send the customer to Stripe's secure payment page.
    public function pay(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);

        if ($order->payment_status === 'paid' || $order->status === 'cancelled') {
            return redirect()->route('account.order', $order);
        }

        if (! $this->stripe->isEnabled()) {
            return redirect()->route('account.order', $order)->with('error', __('Online payment is not available right now.'));
        }

        try {
            // trying again: close the old payment page first, so the order cannot be paid twice
            if (! $this->stripe->closeSession($order)) {
                return redirect()->route('account.order', $order);   // the old page was paid after all
            }

            return redirect()->away($this->stripe->createCheckout($order));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('account.order', $order)->with('error', __('We could not reach the payment service. Try again or pay cash on delivery.'));
        }
    }

    public function success(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);

        $sessionId = $request->query('session_id');

        // Check with Stripe itself, and that the session belongs to THIS order.
        if ($sessionId && $sessionId === $order->stripe_session_id && $this->stripe->isPaid($sessionId)) {
            $this->stripe->markPaid($order);   // also sends the "we have your order" e-mail (once)

            return redirect()->route('shop.success', $order);
        }

        return redirect()->route('account.order', $order)->with('error', __('We could not confirm the payment yet.'));
    }

    public function cancel(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);

        if ($order->payment_method === 'card' && $order->payment_status !== 'paid') {   // a cash order has no card payment to fail
            $order->update(['payment_status' => 'failed']);
        }

        return redirect()->route('account.order', $order)
            ->with('error', __('The payment was not completed. You can try again or switch to cash on delivery.'));
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
