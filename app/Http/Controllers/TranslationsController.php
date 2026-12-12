<?php

namespace App\Http\Controllers;

/**
 * The Arabic words for React as a small script file: /i18n/ar.js?v=<last change>.
 * Before, all ~1,000 words (70 KB) were written inside every Arabic page. As a file with the
 * version in its address, the browser downloads it once and keeps it until ar.json changes.
 * Registered without the "web" group (bootstrap/app.php): no session and no cookie, so it can be cached.
 */
class TranslationsController extends Controller
{
    public function __invoke()
    {
        $words = json_decode((string) @file_get_contents(lang_path('ar.json')), true) ?: [];

        return response('window.SALLA.i18n = ' . json_encode((object) $words, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';', 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    // the address with the version, for the <script> tag in partials/head
    public static function url(): string
    {
        return url('/i18n/ar.js') . '?v=' . @filemtime(lang_path('ar.json'));
    }
}
