<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordCodeMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Forgot password in 3 steps:
 *   1. email  -> we email a 6-digit code (saved HASHED, valid 15 minutes)
 *   2. code   -> max 5 tries, then the code is deleted
 *   3. new password
 */
class PasswordResetController extends Controller
{
    private const MINUTES = 15;

    private const MAX_TRIES = 5;

    // The three pages are drawn by React; the server only checks that each step comes after the one before.
    public function showEmail()
    {
        return view('spa');
    }

    public function sendCode(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);

        // at most 5 codes an hour for one e-mail (any e-mail, so it reveals nothing): no flooding someone's inbox,
        // and no endless fresh codes to guess against
        $sends = 'reset-send:' . sha1(mb_strtolower($data['email']));
        if (RateLimiter::tooManyAttempts($sends, 5)) {
            throw ValidationException::withMessages(['email' => __('Too many codes were asked for this email. Please wait an hour and try again.')]);
        }
        RateLimiter::hit($sends, 3600);

        $user = User::where('email', $data['email'])->first();

        // Same answer whether the email exists or not (don't reveal accounts).
        if ($user && $user->isActive()) {
            $code = (string) random_int(100000, 999999);

            RateLimiter::clear('reset-code:' . sha1(mb_strtolower($user->email)));   // a new code gets its own 5 tries
            PasswordResetToken::updateOrCreate(
                ['email' => $user->email],
                ['token' => Hash::make($code), 'created_at' => now()]
            );

            try {
                Mail::to($user->email)->send(new PasswordCodeMail($code, $user->name));
            } catch (\Throwable $e) {
                // Mail server unreachable: no crash, keep the email typed, ask to retry.
                report($e);
                PasswordResetToken::where('email', $user->email)->delete();

                throw ValidationException::withMessages([
                    'email' => __('We could not send the email right now. Please try again in a minute.'),
                ]);
            }
        }

        $request->session()->put('reset_email', $data['email']);
        $request->session()->put('reset_tries', 0);
        $request->session()->forget('reset_verified');

        $status = __('If this email has an account, we sent a 6-digit code to it.');
        if (config('mail.default') === 'log') {
            $status .= ' ' . __('(Local mode: the email is written to storage/logs/laravel.log)');
        }

        return $this->goTo($request, redirect()->route('password.code')->with('status', $status));
    }

    public function showCode(Request $request)
    {
        if (! $request->session()->has('reset_email')) {
            return redirect()->route('password.request');
        }

        return view('spa');
    }

    public function verifyCode(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);
        $email = $request->session()->get('reset_email');
        $token = $email ? PasswordResetToken::find($email) : null;

        $tries = $request->session()->increment('reset_tries');

        if (! $token || $token->created_at->lt(now()->subMinutes(self::MINUTES))) {
            throw ValidationException::withMessages(['code' => __('This code has expired. Please request a new one.')]);
        }

        if ($tries > self::MAX_TRIES) {
            $token->delete();
            throw ValidationException::withMessages(['code' => __('Too many wrong tries. Please request a new code.')]);
        }

        // the tries are also counted per e-mail, not only per browser: opening many sessions does not give more guesses
        $wrong = 'reset-code:' . sha1(mb_strtolower($email));
        if (! Hash::check($request->input('code'), $token->token)) {
            RateLimiter::hit($wrong, self::MINUTES * 60);
            if (RateLimiter::attempts($wrong) >= self::MAX_TRIES) {
                $token->delete();
                RateLimiter::clear($wrong);
                throw ValidationException::withMessages(['code' => __('Too many wrong tries. Please request a new code.')]);
            }
            throw ValidationException::withMessages(['code' => __('The code is not correct.')]);
        }
        RateLimiter::clear($wrong);

        $request->session()->put('reset_verified', $email);

        return $this->goTo($request, redirect()->route('password.reset'));
    }

    public function showReset(Request $request)
    {
        if (! $request->session()->has('reset_verified')) {
            return redirect()->route('password.request');
        }

        return view('spa');
    }

    public function reset(Request $request)
    {
        $email = $request->session()->get('reset_verified');
        if (! $email) {
            return $this->goTo($request, redirect()->route('password.request'));
        }

        $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::where('email', $email)->firstOrFail();
        // the reset code reached this inbox, so the e-mail is proven too
        $user->forceFill(['password' => $request->input('password'), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $user->signOutEverywhere();   // whoever knew the old password is out

        PasswordResetToken::where('email', $email)->delete();
        $request->session()->forget(['reset_email', 'reset_verified', 'reset_tries']);

        // the e-mail code is not the second step: an account with two-step sign-in still needs its app code
        if ($user->hasTwoFactor()) {
            return $this->goTo($request, TwoFactorController::challenge($request, $user)->with('success', __('Your password was changed.')));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->goTo($request, redirect()->route('home')->with('success', __('Your password was changed.')));
    }
}
