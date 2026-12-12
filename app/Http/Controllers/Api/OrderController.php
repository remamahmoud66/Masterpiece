<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\OrderPlacedMail;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\StripeService;
use App\Support\SendMail;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    // GET /api/orders  (only MY orders)
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->with('items', 'basket.images', 'readyMadeBasket.images', 'card')
            ->latest()
            ->get()
            ->map(fn (Order $order) => $this->present($order));

        return response()->json(['data' => $orders]);
    }

    public function show(Request $request, Order $order, StripeService $stripe)
    {
        $this->own($request, $order);
        $stripe->reconcile($order); // paid on Stripe but never came back? fix it now
        $order->load('items.product.images', 'basket.images', 'card.cardDesign.images', 'readyMadeBasket');

        return response()->json(['data' => $this->present($order, true)]);
    }

    // POST /api/orders  -> creates the order from the session cart
    public function store(Request $request, StripeService $stripe)
    {
        $data = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => ['required', 'regex:/^07[789]\d{7}$/'],
            'delivery_mode' => 'nullable|in:address,recipient',
            // "Let them choose": the recipient fills the address and the day from a private link.
            'city' => 'required_unless:delivery_mode,recipient|nullable|in:' . implode(',', config('salla.cities')),
            'area' => 'required_unless:delivery_mode,recipient|nullable|string|max:100',
            // the street is needed only when the place is not pinned on the map (the pin tells the driver more than a street name)
            'street' => [Rule::requiredIf(fn () => $request->input('delivery_mode') !== 'recipient' && ! $request->filled('latitude')), 'nullable', 'string', 'max:120'],
            'building' => 'required_unless:delivery_mode,recipient|nullable|string|max:30',
            'floor' => 'nullable|string|max:20',
            'address_notes' => 'nullable|string|max:500',
            'latitude' => 'nullable|numeric|between:29,33.5',   // inside Jordan
            'longitude' => 'nullable|numeric|between:34.8,39.5',
            'delivery_date' => 'required_unless:delivery_mode,recipient|nullable|date|after_or_equal:' . today()->addDays(config('salla.min_delivery_days'))->toDateString()
                . '|before_or_equal:' . today()->addDays(config('salla.max_delivery_days'))->toDateString(),
            'payment_method' => 'required|in:cash,card',
        ], [
            'recipient_phone.regex' => __('Enter a Jordanian mobile number like 0791234567.'),
        ]);

        if ($data['payment_method'] === 'card' && ! $stripe->isEnabled()) {
            return response()->json(['message' => __('Online payment is not available right now.')], 422);
        }

        $order = $this->orders->place($request->user(), $data, $data['payment_method']);

        // cash: "we have your order" now. Card: once Stripe confirms the payment (StripeService::markPaid)
        if ($order->payment_method === 'cash') {
            SendMail::later($request->user()->email, new OrderPlacedMail($order));
        }

        return response()->json([
            'data' => ['reference' => $order->reference],
            'redirect' => $order->payment_method === 'card'
                ? route('payment.pay', $order)
                : route('shop.success', $order),
        ], 201);
    }

    public function cancel(Request $request, Order $order)
    {
        $this->own($request, $order);

        if (! $order->canBeCancelled()) {
            return response()->json(['message' => __('This order is already being prepared and cannot be cancelled.')], 422);
        }

        $this->orders->cancel($order);

        return response()->json(['data' => $this->present($order->fresh(['items', 'basket.images', 'readyMadeBasket.images', 'card']))]);
    }

    // After a failed card payment the customer can pay cash instead.
    public function switchToCash(Request $request, Order $order, StripeService $stripe)
    {
        $this->own($request, $order);

        if ($order->payment_status === 'paid' || $order->status === 'cancelled') {
            return response()->json(['message' => __('This order cannot be changed.')], 422);
        }

        // close the card payment page first: the same order must never be paid by card AND in cash
        try {
            if (! $stripe->closeSession($order)) {
                return response()->json(['message' => __('This order is already paid by card.')], 422);
            }
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => __('We could not reach the payment service. Please try again in a minute.')], 422);
        }

        $order->update(['payment_method' => 'cash', 'payment_status' => 'unpaid']);

        return response()->json(['data' => ['reference' => $order->reference]]);
    }

    /**
     * POST /api/orders/{ref}/reorder: "Order it again" on a delivered gift.
     * The cart is replaced by the same basket (or the same ready-made gift) and the same pieces, as far as they are
     * still on sale today: a piece that is gone is left out, a quantity is cut to what is in stock and to what the
     * basket holds. Prices are today's (the cart always reads them fresh). The old card is not copied: it was written
     * for that day. The answer says what was left out, and where to go next.
     */
    public function reorder(Request $request, Order $order, CartService $cart)
    {
        $this->own($request, $order);
        abort_unless($order->status === 'delivered', 422, __('Only a delivered gift can be ordered again.'));

        if ($order->isPackage()) {
            $readyMade = $order->readyMadeBasket;
            if (! $readyMade || $readyMade->trashed() || ! $readyMade->isAvailable()) {
                return response()->json(['message' => __('This gift is no longer available. Have a look at the other ready-made gifts.')], 422);
            }
            $cart->clear();
            $cart->loadReadyMade($readyMade);

            return response()->json(['cart' => $cart->summary(), 'skipped' => [], 'next' => '/cards']);
        }

        $basket = $order->basket;
        if (! $basket || $basket->trashed() || ! $basket->is_active || $basket->stock < 1) {
            return response()->json(['message' => __('This basket is no longer available. Choose another one and add the same pieces.')], 422);
        }

        $cart->clear();
        $cart->setBasket($basket);
        $room = $basket->max_items;
        $skipped = [];
        foreach ($order->items as $item) {
            $product = Product::find($item->product_id);   // a deleted product is not found (soft delete)
            $quantity = $product && $product->is_active ? min($item->quantity, $product->stock, $room) : 0;
            if ($quantity < 1) {
                $skipped[] = $product ? $product->localized('name') : $item->product_name;

                continue;
            }
            if ($quantity < $item->quantity) {
                $skipped[] = $product->localized('name') . ' (−' . ($item->quantity - $quantity) . ')';
            }
            $cart->setItem($product, $quantity);
            $room -= $quantity;
        }

        return response()->json(['cart' => $cart->summary(), 'skipped' => $skipped, 'next' => '/products']);
    }

    private function own(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }

    private function present(Order $order, bool $full = false): array
    {
        $data = [
            'reference' => $order->reference,
            'created_at' => $order->created_at->toIso8601String(),
            'delivery_date' => $order->delivery_date?->toDateString(),
            'status' => $order->status,
            'status_label' => __('order_status.' . $order->status),
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            // in the visitor's language; the stored name is only a fallback (a package shows its own name and photo)
            'basket' => $order->isPackage() ? ($order->readyMadeBasket?->localized('name') ?: $order->basket_name) : ($order->basket?->localized('name') ?: $order->basket_name),
            'basket_image' => $order->isPackage() ? $order->readyMadeBasket?->coverUrl() : $order->basket?->coverUrl(),
            'is_package' => (bool) $order->isPackage(),
            'items_count' => $order->itemsCount(),
            'total' => (float) $order->total,
            'can_cancel' => $order->canBeCancelled(),
            'can_reorder' => $order->status === 'delivered',
            'has_card' => (bool) $order->card,
            'url' => route('account.order', $order),
        ];

        if ($full) {
            $data += [
                'ready_made' => $order->readyMadeBasket?->localized('name'),
                'contents' => $order->packageContents(),
                'basket_price' => (float) $order->basket_price,
                'products_total' => (float) $order->products_total,
                'card_price' => (float) $order->card_price,
                'delivery_fee' => (float) $order->delivery_fee,
                'items' => $order->items->map(fn ($item) => [
                    'name' => $item->product ? $item->product->localized('name') : $item->product_name,
                    'image' => $item->product?->coverUrl(),
                    'unit_price' => (float) $item->unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => (float) $item->line_total,
                ]),
                'card' => $order->card ? $this->presentCard($order) : null,
                'delivery' => $this->presentDelivery($order),
                'packed_photo' => $order->packedPhotoUrl(),
                'packed_at' => $order->packed_at?->translatedFormat(__('j M, H:i')),
                // the gift's journey on the order page: when each stage happened
                'placed_at' => $order->created_at->translatedFormat(__('j M, H:i')),
                'delivered_at' => $order->delivered_at?->translatedFormat(__('j M, H:i')),
                'pay_url' => $order->payment_method === 'card' && $order->payment_status !== 'paid' && $order->status !== 'cancelled'
                    ? route('payment.pay', $order) : null,
            ];
        }

        return $data;
    }

    private function presentCard(Order $order): array
    {
        $card = $order->card;

        return [
            'name' => $card->cardDesign?->localized('name') ?? __('AI designed card'),
            'image' => $card->cardDesign?->coverUrl(),
            'source' => $card->source,
            'message' => $card->message,
            'sender_name' => $card->sender_name,
            'design' => $card->design ?? $card->cardDesign?->design,
            'drawing' => $card->drawingUrl(),
            'qr_url' => $card->publicUrl(),
            'views' => $card->views,
            'opened_at' => $card->opened_at?->translatedFormat(__('j M, H:i')),
            'voice' => $card->voiceUrl(),
            'reply' => $card->replied_at ? [
                'name' => $card->reply_name ?: $order->recipient_name,
                'message' => $card->reply_message,
                'at' => $card->replied_at->translatedFormat(__('j M, H:i')),
            ] : null,
        ];
    }

    private function presentDelivery(Order $order): array
    {
        return [
            'mode' => $order->delivery_mode,
            'awaiting_recipient' => $order->awaitingRecipient(),
            'recipient_url' => $order->recipientUrl(),
            'whatsapp_url' => $this->recipientWhatsappLink($order),
            'recipient_name' => $order->recipient_name,
            'recipient_phone' => $order->recipient_phone,
            'address' => $order->fullAddress(),
            'notes' => $order->address_notes,
            'latitude' => $order->latitude ? (float) $order->latitude : null,
            'longitude' => $order->longitude ? (float) $order->longitude : null,
        ];
    }

    /**
     * "Let them choose": a WhatsApp message the sender can forward to the recipient with their private link.
     * The phone is stored as 07XXXXXXXX; WhatsApp wants 9627XXXXXXXX.
     */
    private function recipientWhatsappLink(Order $order): ?string
    {
        $link = $order->recipientUrl();
        if (! $link) {
            return null;
        }

        $message = __(':sender sent you a gift 🎁 Choose where and when you would like it: :url', [
            'sender' => strtok($order->user->name, ' '),
            'url' => $link,
        ]);

        return 'https://wa.me/962' . substr($order->recipient_phone, 1) . '?text=' . rawurlencode($message);
    }
}
