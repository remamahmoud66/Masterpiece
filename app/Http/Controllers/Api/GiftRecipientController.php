<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\RecipientChoseMail;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Support\SendMail;

// The recipient saves where and when they want the gift. The secret token is the permission.
class GiftRecipientController extends Controller
{
    public function store(Request $request, string $token)
    {
        $order = Order::with('user')->where('recipient_token', $token)->firstOrFail();
        abort_if($order->status === 'cancelled', 404);

        // Once we start preparing, the address can no longer change.
        if (in_array($order->status, ['preparing', 'out_for_delivery', 'delivered'], true)) {
            return response()->json(['message' => __('Your gift is already being prepared, so the address can no longer change.')], 422);
        }

        $data = $request->validate([
            'city' => 'required|in:' . implode(',', config('salla.cities')),
            'area' => 'required|string|max:100',
            'street' => 'required|string|max:120',
            'building' => 'required|string|max:30',
            'floor' => 'nullable|string|max:20',
            'address_notes' => 'nullable|string|max:500',
            'latitude' => 'nullable|numeric|between:29,33.5',
            'longitude' => 'nullable|numeric|between:34.8,39.5',
            'delivery_date' => 'required|date|after_or_equal:' . today()->addDays(config('salla.min_delivery_days'))->toDateString()
                . '|before_or_equal:' . today()->addDays(config('salla.max_delivery_days'))->toDateString(),
        ]);

        $first = ! $order->recipient_confirmed_at;
        $order->update($data + ['recipient_confirmed_at' => now()]);

        // Tell the sender (only the first time); a mail problem never breaks the page.
        if ($first) {
            SendMail::later($order->user->email, new RecipientChoseMail($order));
        }

        return response()->json([
            'message' => __('Done! Your gift arrives on :date.', ['date' => $order->delivery_date->translatedFormat('l j F')]),
            'data' => ['delivery_date' => $order->delivery_date->toDateString(), 'address' => $order->fullAddress()],
        ]);
    }
}
