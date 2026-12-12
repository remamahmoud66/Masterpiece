<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// A suspended account is logged out on its next request, everywhere on the site.
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            // API calls without a browser session (e.g. tokens) have nothing to log out.
            if ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => __('Your account is suspended.')], 403);
            }

            return redirect()->route('login')->with('error', __('Your account is suspended.'));
        }

        return $next($request);
    }
}
