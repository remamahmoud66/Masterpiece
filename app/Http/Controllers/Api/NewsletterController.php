<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    // POST /api/newsletter {email}
    public function store(Request $request)
    {
        $data = $request->validate(['email' => 'required|email:rfc|max:120']);
        $email = mb_strtolower(trim($data['email']));

        $subscriber = NewsletterSubscriber::firstOrCreate(
            ['email' => $email],
            ['locale' => app()->getLocale(), 'user_id' => $request->user()?->id]
        );

        return response()->json([
            'message' => $subscriber->wasRecentlyCreated
                ? __('Thank you — you are on the list. New baskets and offers will reach :email.', ['email' => $email])
                : __('You are already subscribed with :email.', ['email' => $email]),
        ], $subscriber->wasRecentlyCreated ? 201 : 200);
    }
}
