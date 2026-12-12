<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// "See it before it leaves": the photo of the wrapped basket, embedded in the email.
class PackedPhotoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your gift is wrapped and ready 📸'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.packed-photo', with: [
            'photoPath' => storage_path('app/public/' . $this->order->packed_photo),
        ]);
    }
}
