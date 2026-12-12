<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * The second step of signing in, for an account that turned on two-step sign-in (the team, from /admin/security).
 * The password (or Google, or a password reset) proved step one; the account is NOT signed in yet:
 * only its id waits in the session for 5 minutes, until the code from the authenticator app arrives.
 */
class TwoFactorController extends Controller
{
    private const KEY = 'two_factor_login';

    // Called after step one instead of Auth::login(): remember who is half-way, send them to the code page
    public static function challenge(Request $request, User $user, bool $remember = false)
    {
        $request->session()->put(self::KEY, ['id' => $user->id, 'remember' => $remember, 'at' => time()]);

        return redirect()->route('two-factor.login');
    }

    // The page with the 6 boxes (drawn by React)
    public function show(Request $request)
    {
        return $this->pending($request) ? view('spa') : redirect()->route('login');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|string']);

        $user = $this->pending($request);
        if (! $user) {
            throw ValidationException::withMessages(['code' => __('This sign-in has expired. Please log in again.')]);
        }

        // 5 wrong codes for one account = wait 5 minutes (the route also limits each visitor to 6 tries a minute)
        $limit = 'two-factor:' . $user->id;
        if (RateLimiter::tooManyAttempts($limit, 5)) {
            throw ValidationException::withMessages(['code' => __('Too many wrong codes. Please wait a few minutes and try again.')]);
        }
        if (! TwoFactor::verify($user, $user->two_factor_secret, $request->input('code'))) {
            RateLimiter::hit($limit, 300);
            throw ValidationException::withMessages(['code' => __('The code is not correct. Check the app and try again.')]);
        }

        RateLimiter::clear($limit);
        $remember = (bool) $request->session()->pull(self::KEY)['remember'];
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return $this->goTo($request, LoginController::afterLogin($request));
    }

    // The account waiting for its code: only for 5 minutes, and only while it is still active with two-step on
    private function pending(Request $request): ?User
    {
        $waiting = $request->session()->get(self::KEY);
        if (! $waiting || time() - $waiting['at'] > 300) {
            return null;
        }
        $user = User::find($waiting['id']);

        return $user && $user->isActive() && $user->hasTwoFactor() ? $user : null;
    }
}
