<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];

    // Which status can move to which (used by the admin panel).
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['out_for_delivery', 'cancelled'],
        'out_for_delivery' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    protected $fillable = [
        'reference', 'user_id', 'basket_id', 'ready_made_basket_id', 'ready_made_contents',
        'basket_name', 'basket_price', 'products_total', 'card_price', 'delivery_fee', 'total',
        'recipient_name', 'recipient_phone', 'city', 'area', 'street', 'building', 'floor',
        'address_notes', 'latitude', 'longitude', 'delivery_date',
        'payment_method', 'payment_status', 'stripe_session_id',
        'status', 'cancelled_at', 'delivered_at',
        'delivery_mode', 'recipient_token', 'recipient_confirmed_at', 'packed_photo', 'packed_at', 'refunded_at',
    ];

    protected $casts = [
        'ready_made_contents' => 'array',
        'basket_price' => 'decimal:3',
        'products_total' => 'decimal:3',
        'card_price' => 'decimal:3',
        'delivery_fee' => 'decimal:3',
        'total' => 'decimal:3',
        'delivery_date' => 'date',
        'cancelled_at' => 'datetime',
        'delivered_at' => 'datetime',
        'recipient_confirmed_at' => 'datetime',
        'packed_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    // "Send by phone": waiting for the recipient to choose where and when.
    public function awaitingRecipient(): bool
    {
        return $this->delivery_mode === 'recipient' && ! $this->recipient_confirmed_at;
    }

    // The link the sender shares with the recipient (WhatsApp / SMS).
    // The recipient opens this on their phone, so it uses the address a phone can reach (PUBLIC_URL, see
    // config/salla.php), the same rule as the card QR code; 127.0.0.1 would point at the phone itself.
    public function recipientUrl(): ?string
    {
        return $this->recipient_token
            ? config('salla.public_url') . route('gift.recipient', $this->recipient_token, false)
            : null;
    }

    /**
     * "Let them choose": the WhatsApp message the sender forwards to the recipient with their private link.
     * The phone is stored as 07XXXXXXXX; WhatsApp wants 9627XXXXXXXX. No emoji in the text: WhatsApp breaks
     * 4-byte emoji that arrive through a wa.me link and shows "�".
     */
    public function recipientWhatsappUrl(): ?string
    {
        if (! $this->recipient_token || ! $this->recipient_phone) {
            return null;
        }

        $message = __(':sender sent you a gift. Choose where and when you would like it: :url', [
            'sender' => strtok((string) $this->user?->name, ' ') ?: 'Salla',
            'url' => $this->recipientUrl(),
        ]);

        return 'https://wa.me/962' . substr($this->recipient_phone, 1) . '?text=' . rawurlencode($message);
    }

    public function packedPhotoUrl(): ?string
    {
        return $this->packed_photo ? asset('storage/' . $this->packed_photo) : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function basket()
    {
        return $this->belongsTo(Basket::class)->withTrashed();
    }

    public function readyMadeBasket()
    {
        return $this->belongsTo(ReadyMadeBasket::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function card()
    {
        return $this->hasOne(OrderCard::class);
    }

    // Customer can cancel only before the order is being prepared.
    /**
     * Can the CUSTOMER cancel it? Only before preparation, and never once the card payment went through:
     * a paid order is cancelled by the team, who also returns the money (see refundDue()).
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true) && $this->payment_status !== 'paid';
    }

    /** Cancelled after the money arrived (by the team, or a payment that landed late): the customer is owed a refund. */
    public function refundDue(): bool
    {
        return $this->status === 'cancelled' && $this->payment_status === 'paid' && ! $this->refunded_at;
    }

    public function itemsCount(): int
    {
        return $this->isPackage() ? $this->packageCount() : (int) $this->items->sum('quantity');
    }

    /** A ready-made package: no basket and no product lines of its own. */
    public function isPackage(): bool
    {
        return ! $this->basket_id && $this->ready_made_basket_id;
    }

    public function packageCount(): int
    {
        return (int) collect($this->ready_made_contents ?? [])->sum(fn ($c) => (int) ($c['quantity'] ?? 1));
    }

    /** The package's contents as ordered, in the visitor's language. */
    public function packageContents(): array
    {
        $ar = app()->getLocale() === 'ar';

        return collect($this->ready_made_contents ?? [])->map(fn ($c) => [
            'name' => ($ar && ! empty($c['name_ar'])) ? $c['name_ar'] : ($c['name'] ?? ''),
            'quantity' => (int) ($c['quantity'] ?? 1),
        ])->values()->all();
    }

    public function fullAddress(): string
    {
        return collect([
            $this->city ? __($this->city) : null,   // stored in English (config/salla.php), read in the visitor's language
            $this->area,
            $this->street,
            $this->building ? __('Bldg') . ' ' . $this->building : null,
            $this->floor ? __('Floor') . ' ' . $this->floor : null,
        ])->filter()->implode(__(', '));
    }
}
