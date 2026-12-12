<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Uses the language the visitor chose (English or Arabic), saved in the session.
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->hasSession() ? $request->session()->get('locale', config('app.locale')) : config('app.locale');

        // ?lang=ar in the address: each language has its own address, so search engines (which keep no session)
        // can read the Arabic site too. It is remembered like the language switch.
        $asked = $request->query('lang');
        if (in_array($asked, ['en', 'ar'], true)) {
            $locale = $asked;
            if ($request->hasSession()) {
                $request->session()->put('locale', $asked);
            }
        } elseif ($request->is('api/*') && in_array($request->header('X-Locale'), ['en', 'ar'], true)) {
            $locale = $request->header('X-Locale');   // React asks the API in the language of the page it is drawing
        }

        if (in_array($locale, ['en', 'ar'], true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
