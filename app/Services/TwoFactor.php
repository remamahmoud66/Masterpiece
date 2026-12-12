<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Time-based one-time codes (TOTP, RFC 6238): the 6 digits an authenticator app
 * (Google Authenticator, Microsoft Authenticator, 1Password …) shows and changes every 30 seconds.
 * Written here in a few lines instead of adding a package: HMAC-SHA1 of the 30-second step, cut to 6 digits.
 */
class TwoFactor
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';   // base32, the format the apps read

    // A new random key (160 bits), written in base32
    public static function newSecret(): string
    {
        $bits = '';
        foreach (str_split(random_bytes(20)) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn ($five) => self::ALPHABET[bindec($five)], str_split($bits, 5)));
    }

    // The address inside the QR code the app scans
    public static function qrText(string $email, string $secret): string
    {
        $issuer = config('app.name', 'Salla');

        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $email)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&digits=6&period=30';
    }

    // The code for one 30-second step
    public static function code(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), self::decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;
        $number = ((ord($hash[$offset]) & 0x7F) << 24) | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Is this the code of now (or of the 30 seconds before / after, for a phone clock a little off)?
     * A code that worked once is never accepted again for the same account, so a code seen over a shoulder is useless.
     */
    public static function verify(User $user, string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return false;
        }

        $now = intdiv(time(), 30);
        $lastUsed = (int) Cache::get('two-factor-step:' . $user->id, 0);
        foreach ([0, -1, 1] as $drift) {
            $step = $now + $drift;
            if ($step > $lastUsed && hash_equals(self::code($secret, $step), $code)) {
                Cache::put('two-factor-step:' . $user->id, $step, now()->addMinutes(5));

                return true;
            }
        }

        return false;
    }

    private static function decode(string $secret): string
    {
        $bits = '';
        foreach (str_split(strtoupper(rtrim($secret, '='))) as $char) {
            $value = strpos(self::ALPHABET, $char);
            if ($value !== false) {
                $bits .= str_pad(decbin($value), 5, '0', STR_PAD_LEFT);
            }
        }

        return implode('', array_map(fn ($eight) => chr(bindec($eight)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));
    }
}
