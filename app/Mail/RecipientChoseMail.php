<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// "Let them choose": tells the sender the recipient picked the address and the day.
class RecipientChoseMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __(':name chose when to receive your gift', ['name' => $this->order->recipient_name]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.recipient-chose');
    }
}
