<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(['data' => $this->present($request->user())]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:80',
            // Google accounts keep the Google email.
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^07[789]\d{7}$/'],
            'city' => 'nullable|in:' . implode(',', config('salla.cities')),
            'address' => 'nullable|string|max:255',
        ], [
            'phone.regex' => __('Enter a Jordanian mobile number like 0791234567.'),
        ]);

        if ($user->google_id) {
            $data['email'] = $user->email;
        }

        // A new e-mail is not proven yet: it may belong to someone else. Marked unproven, a later Google sign-in
        // by the real owner of that e-mail resets this account's password and sessions (GoogleController::linkByEmail).
        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return response()->json(['data' => $this->present($user), 'message' => __('Profile saved.')]);
    }

    public function avatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $user = $request->user();
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->update(['avatar' => $request->file('avatar')->store('avatars', 'public')]);

        return response()->json(['data' => $this->present($user), 'message' => __('Photo updated.')]);
    }

    public function password(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => $user->google_id ? 'nullable' : 'required',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        if (! $user->google_id && ! Hash::check($request->input('current_password'), $user->password)) {
            return response()->json([
                'message' => __('Your current password is not correct.'),
                'errors' => ['current_password' => [__('Your current password is not correct.')]],
            ], 422);
        }

        $user->update(['password' => $request->input('password')]);
        $user->signOutEverywhere(keep: $request->hasSession() ? $request->session()->getId() : null);   // this browser stays signed in, the others are signed out

        return response()->json(['message' => __('Password changed.')]);
    }

    private function present($user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'city' => $user->city,
            'address' => $user->address,
            'avatar' => $user->avatarUrl(),
            'initials' => $user->initials(),
            'google' => (bool) $user->google_id,
            'orders_count' => $user->orders()->count(),
            'member_since' => $user->created_at->translatedFormat('F Y'),
        ];
    }
}
