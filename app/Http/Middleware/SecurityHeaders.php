<?php

namespace App\Http\Middleware;

use App\Support\Seo;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * The security headers a shop on the open internet should send with every page.
 *  - nobody can frame Salla inside another site (click-jacking)
 *  - the browser never guesses a file's type (an "image" that is really a script)
 *  - other sites only learn our domain, not the full address, when a visitor clicks a link out
 *  - only Salla itself may ask for the microphone (voice card) and the location (map pin); never the camera
 *  - on https, the browser is told to always come back over https
 *  - Content-Security-Policy: the browser runs only Salla's own scripts (and the few inline ones carrying this
 *    request's nonce), so an injected <script> or a script from another site never runs
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // a fresh random nonce for this page: @vite and the inline <script nonce="…"> in the views use it
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(self), geolocation=(self), payment=(self)');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $headers->set('Content-Security-Policy', $this->policy($nonce));
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $headers->remove('X-Powered-By');
        header_remove('X-Powered-By');   // PHP adds it itself, outside Laravel's response (php.ini expose_php = Off does the same)

        // private pages never appear in search results — above all the secret links (QR card, recipient page)
        if (Seo::isPrivate($request)) {   // the list is in App\Support\Seo::PRIVATE
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    /**
     * What the browser may load. Everything comes from Salla itself, with three outside exceptions:
     * the OpenStreetMap tiles of the delivery map, and (only while `npm run dev` is running) the Vite dev server.
     * style 'unsafe-inline' stays: React writes style="…" attributes and the cards are SVG with their own <style>.
     */
    private function policy(string $nonce): string
    {
        $dev = Vite::isRunningHot() ? rtrim(file_get_contents(Vite::hotFile())) : '';
        $devSocket = $dev ? preg_replace('#^http#', 'ws', $dev) : '';

        $rules = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' {$dev}",
            "style-src 'self' 'unsafe-inline' {$dev}",
            "img-src 'self' data: blob: https://*.tile.openstreetmap.org {$dev}",
            "font-src 'self' data: {$dev}",
            "connect-src 'self' {$dev} {$devSocket}",
            "media-src 'self' blob:",
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        return implode('; ', array_map(fn ($rule) => trim(preg_replace('/ +/', ' ', $rule)), $rules));
    }
}
