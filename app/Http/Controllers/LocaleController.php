<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        $request->session()->put('locale', $locale);

        // back to the same page, without a ?lang= that would switch the language back
        // url()->previous() trusts the browser's Referer header, which can be another site: only our own pages
        $back = url()->previous();
        $parts = parse_url($back);
        if (($parts['host'] ?? null) !== $request->getHost()) {
            return redirect('/');
        }
        parse_str($parts['query'] ?? '', $query);
        unset($query['lang']);
        $back = strtok($back, '?') . ($query ? '?' . http_build_query($query) : '');

        return redirect()->to($back);
    }
}
