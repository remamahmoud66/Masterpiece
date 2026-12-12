<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

/**
 * Behind a load balancer or Cloudflare the site must believe the proxy about https and the visitor's real address
 * (otherwise: no secure cookies, no HSTS, and every visitor shares one rate limit). Directly on the internet it must
 * believe nobody, or anyone could fake their address to escape the limits. So it is a setting: TRUSTED_PROXIES in .env
 * ("*" for a hosting panel / Cloudflare in front, a list of addresses, or empty when nothing is in front).
 */
class TrustProxies extends Middleware
{
    protected function proxies()
    {
        $proxies = trim((string) config('salla.trusted_proxies'));

        return match ($proxies) {
            '' => null,
            '*' => '*',
            default => array_map('trim', explode(',', $proxies)),
        };
    }
}
