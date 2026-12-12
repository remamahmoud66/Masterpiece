<?php

namespace App\Mail;

use App\Models\OrderCard;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Sent to the sender when the recipient replies from the QR card page.
class GiftThanksMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public OrderCard $card)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __(':name replied to your gift ❤', ['name' => $this->card->reply_name ?: $this->card->order->recipient_name]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.gift-thanks');
    }
}
