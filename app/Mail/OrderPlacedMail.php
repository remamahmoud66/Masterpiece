<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// "We have your order": sent when a cash order is placed, or when a card order is paid.
class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('We have your order :ref', ['ref' => $this->order->reference]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-placed');
    }
}
