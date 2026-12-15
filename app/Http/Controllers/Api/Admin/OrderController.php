<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PackedPhotoMail;
use App\Models\Order;
use App\Models\OrderCard;
use App\Services\OrderService;
use App\Services\StripeService;
use App\Support\Search;
use App\Support\SendMail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:' . implode(',', Order::STATUSES),
            'search' => 'nullable|string|max:60',
            'date' => 'nullable|date',
        ]);

        $orders = $this->filtered($request)->latest()->paginate(20)->withQueryString();   // 20 a page, like every admin list

        return response()->json([
            'data' => collect($orders->items())->map(fn (Order $o) => [
                'id' => $o->id,
                'reference' => $o->reference,
                'customer' => $o->user->name,
                'recipient' => $o->recipient_name,
                'city' => $o->city,
                'pieces' => $o->isPackage() ? $o->packageCount() : (int) $o->pieces,
                'is_package' => (bool) $o->isPackage(),
                'total' => (float) $o->total,
                'payment_method' => $o->payment_method,
                'payment_status' => $o->payment_status,
                'refund_due' => $o->refundDue(),
                'status' => $o->status,
                'next' => Order::TRANSITIONS[$o->status],
                'delivery_date' => $o->delivery_date?->toDateString(),
                'awaiting_recipient' => $o->awaitingRecipient(),
                'has_photo' => (bool) $o->packed_photo,
                'created_at' => $o->created_at->format('Y-m-d H:i'),
            ]),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
                'from' => $orders->firstItem() ?? 0,   // the number of the first row on this page (rows are numbered 1, 2, 3…)
            ],
        ]);
    }

    public function show(Order $order, StripeService $stripe)
    {
        $stripe->reconcile($order);
        $order->load('user', 'items', 'card.cardDesign.images', 'readyMadeBasket');

        return response()->json(['data' => [
            'id' => $order->id,
            'reference' => $order->reference,
            'status' => $order->status,
            'next' => Order::TRANSITIONS[$order->status],
            'created_at' => $order->created_at->format('Y-m-d H:i'),
            'customer' => [
                'name' => $order->user->name,
                'email' => $order->user->email,
                'phone' => $order->user->phone,
            ],
            'basket' => $order->basket_name,
            'ready_made' => $order->readyMadeBasket?->name,
            'is_package' => (bool) $order->isPackage(),
            'contents' => $order->packageContents(),
            'items' => $order->items->map(fn ($i) => [
                'name' => $i->product_name,
                'quantity' => $i->quantity,
                'unit_price' => (float) $i->unit_price,
                'line_total' => (float) $i->line_total,
            ]),
            'basket_price' => (float) $order->basket_price,
            'products_total' => (float) $order->products_total,
            'card_price' => (float) $order->card_price,
            'delivery_fee' => (float) $order->delivery_fee,
            'total' => (float) $order->total,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'refund_due' => $order->refundDue(),
            // the refund button sends the money back through Stripe itself (otherwise it only records a refund done by hand)
            'refund_by_stripe' => $order->payment_method === 'card' && $order->stripe_session_id && $stripe->isEnabled(),
            'refunded_at' => $order->refunded_at?->translatedFormat(__('j M Y, H:i')),
            'delivery' => [
                'recipient' => $order->recipient_name,
                'phone' => $order->recipient_phone,
                'address' => $order->fullAddress(),
                'notes' => $order->address_notes,
                'date' => $order->delivery_date?->toDateString(),
                'mode' => $order->delivery_mode,
                'awaiting_recipient' => $order->awaitingRecipient(),
                'recipient_url' => $order->recipientUrl(),
                'latitude' => $order->latitude ? (float) $order->latitude : null,
                'longitude' => $order->longitude ? (float) $order->longitude : null,
            ],
            'card' => $order->card ? $this->cardDetails($order->card) : null,
            'packed_photo' => $order->packedPhotoUrl(),
            'packed_at' => $order->packed_at?->format('Y-m-d H:i'),
        ]]);
    }

    // "See it before it leaves": the team uploads a photo of the wrapped basket; the customer gets it by email.
    public function packedPhoto(Request $request, Order $order)
    {
        $request->validate(['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:6144']);

        if ($order->packed_photo) {
            Storage::disk('public')->delete($order->packed_photo);
        }
        $path = $request->file('photo')->store('packed', 'public');
        $first = ! $order->packed_at;
        $order->update(['packed_photo' => $path, 'packed_at' => now()]);

        if ($first) {
            SendMail::later($order->user->email, new PackedPhotoMail($order));   // after the answer: the admin does not wait for the mail server
        }

        return response()->json(['message' => __('Photo saved. The customer can see it now.'), 'url' => $order->packedPhotoUrl()]);
    }

    // Moves the order to its next step (only allowed moves, see Order::TRANSITIONS).
    // The money of a paid-then-cancelled order went back to the customer (done in Stripe or by hand): record it.
    public function markRefunded(Order $order, StripeService $stripe)
    {
        abort_unless($order->refundDue(), 422, __('This order has no refund waiting.'));

        // paid by card: the money really goes back to the card through Stripe (cash is given back by hand)
        if ($order->payment_method === 'card' && $order->stripe_session_id && $stripe->isEnabled()) {
            try {
                $stripe->refund($order);
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['message' => __('Stripe did not accept the refund. Try again, or refund it from the Stripe dashboard.')], 422);
            }
            $order->update(['refunded_at' => now()]);

            return response()->json(['message' => __('Refunded to the customer\'s card.')]);
        }

        $order->update(['refunded_at' => now()]);

        return response()->json(['message' => __('Marked as refunded.')]);
    }

    public function updateStatus(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate(['status' => 'required|in:' . implode(',', Order::STATUSES)]);

        if (! in_array($data['status'], Order::TRANSITIONS[$order->status], true)) {
            return response()->json(['message' => __('An order cannot move from :from to :to.', [
                // the names the admin reads ("Out for delivery"), not the stored codes ("out_for_delivery")
                'from' => __('order_status.' . $order->status), 'to' => __('order_status.' . $data['status']),
            ])], 422);
        }

        // "Let them choose": we cannot prepare a gift that has no address yet.
        if ($order->awaitingRecipient() && in_array($data['status'], ['preparing', 'out_for_delivery', 'delivered'], true)) {
            return response()->json(['message' => __('The recipient has not chosen the address and day yet.')], 422);
        }

        // a card order is prepared only after Stripe confirmed the money
        if ($order->payment_method === 'card' && $order->payment_status !== 'paid' && $data['status'] !== 'cancelled') {
            return response()->json(['message' => __('This card order is not paid yet.')], 422);
        }

        if ($data['status'] === 'cancelled') {
            $orders->cancel($order); // also puts the stock back
        } else {
            $order->update([
                'status' => $data['status'],
                'delivered_at' => $data['status'] === 'delivered' ? now() : $order->delivered_at,
                // Cash is collected on delivery.
                'payment_status' => $data['status'] === 'delivered' && $order->payment_method === 'cash' ? 'paid' : $order->payment_status,
            ]);
        }

        return response()->json(['message' => __('Order updated.'), 'status' => $order->fresh()->status, 'next' => Order::TRANSITIONS[$order->fresh()->status]]);
    }

    /** The orders list with the admin's filters: status, delivery day, and a search over reference, recipient and customer. */
    private function filtered(Request $request): Builder
    {
        $query = Order::with('user')->withSum('items as pieces', 'quantity');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('date')) {
            $query->whereDate('delivery_date', $request->input('date'));
        }
        if ($request->filled('search')) {
            $term = Search::contains($request->input('search'));
            $query->where(fn ($q) => $q->where('reference', 'like', $term)
                ->orWhere('recipient_name', 'like', $term)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
        }

        return $query;
    }

    private function cardDetails(OrderCard $card): array
    {
        return [
            'name' => $card->cardDesign?->name ?? 'AI designed card',
            'message' => $card->message,
            'sender_name' => $card->sender_name,
            'qr_url' => $card->publicUrl(),
            'views' => $card->views,
            'opened_at' => $card->opened_at?->format('Y-m-d H:i'),
            'voice' => $card->voiceUrl(),
            'reply' => $card->replied_at ? [
                'name' => $card->reply_name,
                'message' => $card->reply_message,
                'at' => $card->replied_at->format('Y-m-d H:i'),
            ] : null,
        ];
    }
}
