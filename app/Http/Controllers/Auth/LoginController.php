<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    // The login page (drawn by React). A ?back=/checkout in the address is remembered for after signing in.
    public function show(Request $request)
    {
        self::rememberBack($request);

        return view('spa');
    }

    /**
     * React pages send a guest to log in with ?back=/checkout (in the address, or with the form),
     * so they come back to it after signing in.
     */
    public static function rememberBack(Request $request): void
    {
        if ($back = self::backPath($request)) {
            $request->session()->put('url.intended', url($back));
        }
    }

    /** The page to come back to, or null. Only a path on this site is accepted ("/x", never "//other.com"), so it cannot send anyone away. */
    public static function backPath(Request $request): ?string
    {
        $back = $request->input('back');
        $onThisSite = is_string($back) && str_starts_with($back, '/') && ! str_starts_with($back, '//') && ! str_contains($back, '\\');

        return $onThisSite ? $back : null;
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Two locks, 15 minutes each (counted for every e-mail typed, even unknown ones, so nothing reveals which accounts exist):
        // - this account from this address: 10 wrong tries. A stranger who types wrong passwords locks only themselves,
        //   the real owner on his own phone/computer still signs in.
        // - this account from everywhere: 50 wrong tries, so guessing from many machines still stops.
        $email = sha1(mb_strtolower($credentials['email']));
        $here = 'login:' . $email . '|' . $request->ip();
        $everywhere = 'login:' . $email;
        foreach ([$here => 10, $everywhere => 50] as $limit => $tries) {
            if (RateLimiter::tooManyAttempts($limit, $tries)) {
                throw ValidationException::withMessages(['email' => trans_choice('Too many wrong passwords for this account. Try again in :count minute, or reset your password.|Too many wrong passwords for this account. Try again in :count minutes, or reset your password.', max(1, (int) ceil(RateLimiter::availableIn($limit) / 60)))]);
            }
        }

        // A wrong password gets the same answer for every email, so nobody can test which accounts exist or are suspended.
        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! $user->password || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($here, 15 * 60);
            RateLimiter::hit($everywhere, 15 * 60);
            throw ValidationException::withMessages(['email' => __('The email or password is incorrect.')]);
        }
        RateLimiter::clear($here);   // the owner's right password clears his own address; tries from elsewhere still count
        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => __('Your account is suspended.')]);
        }

        // two-step sign-in on: the password was step one, the code from the app is step two (not signed in yet)
        if ($user->hasTwoFactor()) {
            self::rememberBack($request);

            return $this->goTo($request, TwoFactorController::challenge($request, $user, $request->boolean('remember')));
        }

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();
        self::rememberBack($request);

        return $this->goTo($request, self::afterLogin($request));
    }

    public function logout(Request $request)
    {
        $locale = $request->session()->get('locale');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(array_filter(['locale' => $locale]));   // the site stays in the language they were reading

        return redirect()->route('home');
    }

    // Admins go to the dashboard; customers go back to where they were.
    public static function afterLogin(Request $request)
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        self::forgetAdminIntended($request);

        return redirect()->intended(route('home'));
    }

    // A customer who once opened an admin address is never sent back to a "not allowed" page after signing in.
    public static function forgetAdminIntended(Request $request): void
    {
        $intended = (string) $request->session()->get('url.intended', '');
        if (str_starts_with(parse_url($intended, PHP_URL_PATH) ?? '', '/admin')) {
            $request->session()->forget('url.intended');
        }
    }
}
