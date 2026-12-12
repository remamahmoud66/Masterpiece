<?php

namespace App\Services;

use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private CartService $cart, private StripeService $stripe) {}

    /**
     * Turn the session cart into a real order.
     * Everything runs in one transaction, and stock rows are locked so two
     * customers can never buy the last piece at the same time.
     */
    public function place(User $user, array $delivery, string $paymentMethod): Order
    {
        $cart = $this->cart->get();
        $summary = $this->cart->summary();

        if (! empty($summary['errors'])) {
            throw ValidationException::withMessages(['cart' => $summary['errors'][0]]);
        }

        $order = DB::transaction(function () use ($user, $delivery, $paymentMethod, $cart, $summary) {
            // A ready-made package is its own whole order: one piece from its own stock, nothing else.
            if ($summary['ready_made']) {
                return $this->placePackage($user, $delivery, $paymentMethod, $cart, $summary);
            }

            $basket = Basket::whereKey($cart['basket_id'])->lockForUpdate()->firstOrFail();
            if (! $basket->is_active || $basket->stock < 1) {
                throw ValidationException::withMessages(['cart' => __('The basket you chose just sold out.')]);
            }

            $products = Product::whereIn('id', array_keys($cart['items']))->lockForUpdate()->get()->keyBy('id');
            foreach ($cart['items'] as $productId => $quantity) {
                $product = $products->get($productId);
                if (! $product || ! $product->is_active || $product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'cart' => __(':name is no longer available in this quantity.', ['name' => $product?->localized('name') ?? '#' . $productId]),
                    ]);
                }
            }

            // The prices shown to the customer were read before the rows were locked. If the team changed a price in
            // between, stop here: the customer reviews the new total instead of being charged something they never saw.
            $shown = collect($summary['items'])->keyBy('id');
            $changed = (float) $basket->price !== (float) ($summary['basket']['price'] ?? $basket->price);
            foreach ($products as $product) {
                $changed = $changed || ! $shown->has($product->id) || (float) $product->price !== (float) $shown[$product->id]['price'];
            }
            // the card design is read again under the lock too: hidden meanwhile = refused, new price = review again
            if (! empty($cart['card']['card_design_id'])) {
                $design = CardDesign::whereKey($cart['card']['card_design_id'])->lockForUpdate()->first();
                if (! $design || ! $design->is_active) {
                    throw ValidationException::withMessages(['cart' => __('The card you chose is no longer available. Please choose another.')]);
                }
                $changed = $changed || (float) $design->price !== (float) $summary['card_price'];
            }
            if ($changed) {
                throw ValidationException::withMessages(['cart' => __('A price in your basket has just changed. Please review the total and confirm again.')]);
            }

            $order = Order::create([
                'reference' => $this->newReference(),
                'user_id' => $user->id,
                'basket_id' => $basket->id,
                'basket_name' => $basket->name,
                'basket_price' => $basket->price,
                'products_total' => $summary['products_total'],
                'card_price' => $summary['card_price'],
                'delivery_fee' => $summary['delivery_fee'],
                'total' => $summary['total'],
            ] + $this->deliveryFields($delivery, $paymentMethod));

            foreach ($cart['items'] as $productId => $quantity) {
                $product = $products->get($productId);
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'line_total' => round($product->price * $quantity, 3),
                ]);
                $product->decrement('stock', $quantity);
            }

            $basket->decrement('stock');
            $this->attachCard($order, $cart);

            return $order;
        });

        $this->cart->clear();

        return $order;
    }

    /** A ready-made package: checked and counted under a lock, its contents kept on the order as they were. */
    private function placePackage(User $user, array $delivery, string $paymentMethod, array $cart, array $summary): Order
    {
        $rm = ReadyMadeBasket::whereKey($summary['ready_made']['id'])->lockForUpdate()->first();
        if (! $rm || ! $rm->is_active) {
            throw ValidationException::withMessages(['cart' => __('This ready-made gift is no longer available.')]);
        }
        if ($rm->stock < 1) {
            throw ValidationException::withMessages(['cart' => __('This gift is sold out at the moment.')]);
        }

        $changed = (float) $rm->price !== (float) $summary['ready_made']['price'];
        if (! empty($cart['card']['card_design_id'])) {
            $design = CardDesign::whereKey($cart['card']['card_design_id'])->lockForUpdate()->first();
            if (! $design || ! $design->is_active) {
                throw ValidationException::withMessages(['cart' => __('The card you chose is no longer available. Please choose another.')]);
            }
            $changed = $changed || (float) $design->price !== (float) $summary['card_price'];
        }
        if ($changed) {
            throw ValidationException::withMessages(['cart' => __('A price in your basket has just changed. Please review the total and confirm again.')]);
        }

        $order = Order::create([
            'reference' => $this->newReference(),
            'user_id' => $user->id,
            'basket_id' => null,
            'ready_made_basket_id' => $rm->id,
            'ready_made_contents' => $rm->contents ?? [],
            'basket_name' => $rm->name,
            'basket_price' => $rm->price,
            'products_total' => 0,
            'card_price' => $summary['card_price'],
            'delivery_fee' => $summary['delivery_fee'],
            'total' => $summary['total'],
        ] + $this->deliveryFields($delivery, $paymentMethod));

        $rm->decrement('stock');
        $this->attachCard($order, $cart);

        return $order;
    }

    /** Where, when and how it is paid (the same for a built basket and a package). */
    private function deliveryFields(array $delivery, string $paymentMethod): array
    {
        // "Let them choose": no address yet, the recipient fills it from a private link.
        $recipientMode = ($delivery['delivery_mode'] ?? 'address') === 'recipient';

        return [
            'recipient_name' => $delivery['recipient_name'],
            'recipient_phone' => $delivery['recipient_phone'],
            'delivery_mode' => $recipientMode ? 'recipient' : 'address',
            'recipient_token' => $recipientMode ? Str::random(32) : null,
            'city' => $recipientMode ? null : $delivery['city'],
            'area' => $recipientMode ? null : $delivery['area'],
            'street' => $recipientMode ? null : $delivery['street'],
            'building' => $recipientMode ? null : $delivery['building'],
            'floor' => $recipientMode ? null : ($delivery['floor'] ?? null),
            'address_notes' => $recipientMode ? null : ($delivery['address_notes'] ?? null),
            'latitude' => $recipientMode ? null : ($delivery['latitude'] ?? null),
            'longitude' => $recipientMode ? null : ($delivery['longitude'] ?? null),
            'delivery_date' => $recipientMode ? null : $delivery['delivery_date'],
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentMethod === 'card' ? 'pending' : 'unpaid',
            'status' => 'pending',
        ];
    }

    private function attachCard(Order $order, array $cart): void
    {
        if ($cart['card']) {
            $order->card()->create([
                'card_design_id' => $cart['card']['card_design_id'] ?? null,
                'source' => $cart['card']['source'],
                'sender_name' => $cart['card']['sender_name'] ?? null,
                'message' => $cart['card']['message'] ?? null,
                'drawing_path' => $this->keepDrawing($cart['card']['drawing_path'] ?? null),
                'voice_path' => $this->keepDrawing($cart['card']['voice_path'] ?? null),
                'design' => $cart['card']['design'] ?? null,
                'qr_token' => Str::random(32),
            ]);
        }
    }

    // Put the stock back when an order is cancelled.
    public function cancel(Order $order): void
    {
        // A card order: close its Stripe payment page first, so it cannot be paid after it is cancelled.
        // If it was paid at the last second, it stays paid and the team sees "refund due".
        if ($order->payment_method === 'card' && $order->status !== 'cancelled') {
            try {
                $this->stripe->closeSession($order);
            } catch (\Throwable $e) {
                report($e);
                throw ValidationException::withMessages(['order' => __('We could not reach the payment service. Please try again in a minute.')]);
            }
        }

        DB::transaction(function () use ($order) {
            // Lock the order row and look again: two cancels at the same moment (a double click, or the
            // customer and the team together) must put the stock back only once.
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $order || $order->status === 'cancelled') {
                return;
            }
            $order->load('items');

            foreach ($order->items as $item) {
                Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
            }
            if ($order->basket_id) {
                Basket::withTrashed()->whereKey($order->basket_id)->increment('stock');
            } elseif ($order->ready_made_basket_id) {
                // a ready-made package goes back on its own shelf
                ReadyMadeBasket::withTrashed()->whereKey($order->ready_made_basket_id)->increment('stock');
            }

            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                // paid stays paid (an admin refunds it); an unpaid cash order stays unpaid; a card payment that never finished failed
                'payment_status' => $order->payment_status === 'paid' ? 'paid' : ($order->payment_method === 'cash' ? 'unpaid' : 'failed'),
            ]);
        });
    }

    private function newReference(): string
    {
        do {
            $reference = 'SL-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (Order::where('reference', $reference)->exists());

        return $reference;
    }

    // Move the handwriting from the temporary folder to the cards folder.
    private function keepDrawing(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $final = 'cards/' . basename($path);
        Storage::disk('public')->move($path, $final);

        return $final;
    }
}
