<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        if (! config('services.google.client_id')) {
            return redirect()->route('login')->with('error', __('Google sign-in is not set up yet.'));
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->with('error', __('Google sign-in was cancelled or failed. Please try again.'));
        }

        // 1) Already linked to Google
        $user = User::where('google_id', $google->getId())->first();

        // 2) Same email registered before -> link it (Google has verified this email)
        if (! $user && $google->getEmail()) {
            $user = User::where('email', $google->getEmail())->first();
            if ($user) {
                self::linkByEmail($user, $google->getId());
            }
        }

        // 3) New customer
        if (! $user) {
            $user = User::create([
                'name' => $google->getName() ?: Str::before($google->getEmail(), '@'),
                'email' => $google->getEmail(),
                'google_id' => $google->getId(),
                'password' => Str::random(40), // never used, they log in with Google
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if (! $user->isActive()) {
            return redirect()->route('login')->with('error', __('Your account is suspended.'));
        }

        // Google proves who they are, but an account with two-step sign-in still needs its code
        if ($user->hasTwoFactor()) {
            return TwoFactorController::challenge($request, $user, true);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return LoginController::afterLogin($request);
    }

    /**
     * Link Google to an account that was registered with the same e-mail.
     * If that e-mail was never proven (no verified_at), the password on the account may belong to someone else:
     * a stranger could have signed up first with the owner's address and be waiting ("pre-hijacking").
     * Google has just proven the real owner, so the old password and every open session of that account stop working.
     */
    public static function linkByEmail(User $user, string $googleId): void
    {
        $fill = ['google_id' => $googleId];

        if (! $user->email_verified_at) {
            $fill['password'] = Str::random(40);          // the stranger's password stops working
            $fill['remember_token'] = Str::random(60);    // and so does any "remember me" cookie
            $fill['email_verified_at'] = now();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();   // signed-in browsers are signed out
            }
        }

        $user->forceFill($fill)->save();
    }
}
