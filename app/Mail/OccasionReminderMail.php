<?php

namespace App\Mail;

use App\Models\Occasion;
use App\Models\ReadyMadeBasket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// "Mum's birthday is in 7 days" + three ready-made ideas that fit the occasion.
class OccasionReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Occasion $occasion)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans_choice("{0} :name's :type is today|{1} :name's :type is tomorrow|[2,*] :name's :type is in :count days", $this->occasion->daysLeft(), [
            'name' => $this->occasion->person_name,
            'type' => mb_strtolower(__('occasion_type.' . $this->occasion->type)),
        ]));
    }

    public function content(): Content
    {
        // birthdays -> birthday sets first, then the most recent ones
        $ideas = ReadyMadeBasket::with('images')->where('is_active', true)
            ->orderByRaw('occasion = ? desc', [$this->occasion->type === 'birthday' ? 'birthday' : 'love'])
            ->latest('id')->take(3)->get();

        return new Content(view: 'emails.occasion-reminder', with: ['ideas' => $ideas]);
    }
}
