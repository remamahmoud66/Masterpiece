<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderCard extends Model
{
    protected $fillable = [
        'order_id', 'card_design_id', 'source', 'sender_name', 'message',
        'drawing_path', 'voice_path', 'design', 'qr_token', 'opened_at', 'views',
        'reply_name', 'reply_message', 'replied_at',
    ];

    protected $casts = [
        'design' => 'array',
        'opened_at' => 'datetime',
        'replied_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function cardDesign()
    {
        return $this->belongsTo(CardDesign::class)->withTrashed();
    }

    // The public page the QR code opens.
    public function publicUrl(): string
    {
        // config('salla.public_url'): an address a phone can open (see config/salla.php)
        return config('salla.public_url') . route('cards.public', $this->qr_token, false);
    }

    public function voiceUrl(): ?string
    {
        return $this->voice_path ? asset('storage/' . $this->voice_path) : null;
    }

    public function drawingUrl(): ?string
    {
        return $this->drawing_path ? asset('storage/' . $this->drawing_path) : null;
    }

    /** The sample QR codes on the home page open this card. Not saved: it only shows what a recipient would see. */
    public static function demo(): self
    {
        $arabic = app()->getLocale() === 'ar';

        return new self([
            'source' => 'ai',
            'sender_name' => $arabic ? 'لينا' : 'Lina',
            'message' => $arabic
                ? 'القهوة عليّ هالصبح. صحتين، وإلك يوم حلو.'
                : 'Coffee is on me this morning. Have a lovely day.',
            'design' => [
                'paper' => '#F7F4EE', 'ink' => '#241A12', 'accent' => '#9B4433', 'motif' => 'coffee', 'layout' => 'classic',
                'pattern' => 'grain', 'border' => 'none', 'font' => 'script',
                'headline' => $arabic ? 'صباح الخير' : 'Good morning',
            ],
        ]);
    }

    /**
     * The card a QR code opens, or null when there is none to show (unknown, or its order was cancelled).
     * Opening it counts a view and remembers the first time it was opened (the sender sees both).
     */
    public static function openByToken(string $token): ?self
    {
        if ($token === 'demo') {
            return self::demo();
        }

        $card = self::with('cardDesign.images', 'order')->where('qr_token', $token)->first();
        if (! $card || $card->order->status === 'cancelled') {
            return null;
        }

        $card->increment('views');
        if (! $card->opened_at) {
            $card->update(['opened_at' => now()]);
        }

        return $card;
    }
}
