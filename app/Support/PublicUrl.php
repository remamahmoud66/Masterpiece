<?php

namespace App\Support;

/**
 * The address a phone can open (QR codes, the "let them choose" gift link). See config/salla.php.
 *
 * PUBLIC_URL can be:
 * - empty            → APP_URL (the live server, where APP_URL is already the public address);
 * - an address       → used as it is (http://10.7.2.195:8000);
 * - "auto"           → this laptop's Wi-Fi address, found each time the site starts, with APP_URL's port.
 *                      The router gives the laptop a new address on every network, so on the day of a demo
 *                      nothing has to be edited. With no network it falls back to APP_URL.
 */
class PublicUrl
{
    /**
     * @param  callable|null  $detect  returns the laptop's address or null (tests pass a fake one)
     */
    public static function resolve(?string $setting, string $appUrl, ?callable $detect = null): string
    {
        $appUrl = rtrim($appUrl, '/');
        $setting = trim((string) $setting);

        if ($setting === '') {
            return $appUrl;
        }
        if (strtolower($setting) !== 'auto') {
            return rtrim($setting, '/');
        }

        $ip = ($detect ?? [self::class, 'lanAddress'])();
        if (! $ip) {
            return $appUrl;
        }

        $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: 'http';
        $port = parse_url($appUrl, PHP_URL_PORT);

        return "{$scheme}://{$ip}" . ($port ? ":{$port}" : '');
    }

    /**
     * This computer's address on the local network (10.x, 172.16–31.x or 192.168.x), or null.
     *
     * A UDP "connection" sends nothing: it only asks Windows which network card it would use to reach the
     * internet, and that card's address is the one phones on the same Wi-Fi can reach.
     */
    public static function lanAddress(): ?string
    {
        static $found = false, $ip = null;
        if ($found) {
            return $ip;
        }
        $found = true;

        $socket = @stream_socket_client('udp://8.8.8.8:53', $errno, $error, 1);
        if ($socket) {
            $name = (string) stream_socket_get_name($socket, false);   // "10.7.2.195:51234"
            fclose($socket);
            $candidate = substr($name, 0, (int) strrpos($name, ':'));
            if (self::isPrivate($candidate)) {
                return $ip = $candidate;
            }
        }

        // No route to the internet (a hotspot without data): look at the computer's own addresses instead
        foreach (gethostbynamel(gethostname()) ?: [] as $candidate) {
            if (self::isPrivate($candidate)) {
                return $ip = $candidate;
            }
        }

        return null;
    }

    public static function isPrivate(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) === false   // a private range…
            && ! str_starts_with($ip, '127.');                                              // …that is not this PC only
    }
}
