<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\GiftThanksMail;
use App\Models\OrderCard;
use App\Support\SendMail;
use Illuminate\Http\Request;

/**
 * The recipient (no account) replies from the QR card page.
 * The secret qr_token in the URL is the permission. The sender gets an email.
 */
class CardReplyController extends Controller
{
    public function store(Request $request, string $token)
    {
        $data = $request->validate([
            'reply_name' => 'nullable|string|max:80',
            'reply_message' => 'required|string|min:2|max:500',
        ], [], ['reply_message' => __('message')]);

        // The demo card on the home page: pretend, save nothing.
        if ($token === 'demo') {
            return response()->json(['message' => __('Your thank-you is on its way.')]);
        }

        $card = OrderCard::with('order.user')->where('qr_token', $token)->firstOrFail();
        abort_if($card->order->status === 'cancelled', 404);

        // one thank-you per card: it cannot be replaced, and the sender is never flooded with e-mails
        if ($card->replied_at) {
            return response()->json(['message' => __('You already said thank you')], 422);
        }

        $card->update([
            'reply_name' => isset($data['reply_name']) ? strip_tags($data['reply_name']) : null,
            'reply_message' => strip_tags($data['reply_message']),
            'replied_at' => now(),
        ]);

        // A mail problem never breaks the recipient's page; the reply is saved anyway.
        SendMail::later($card->order->user->email, new GiftThanksMail($card));

        return response()->json(['message' => __('Your thank-you is on its way.')]);
    }
}
