<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Where to go after a form. A classic form gets the redirect itself; React sends its forms with fetch
     * and asks for JSON, so it gets the address and opens it (a full load: the signed-in user and the
     * security token change, and a message saved with ->with() still shows on that page).
     */
    protected function goTo(Request $request, RedirectResponse $redirect)
    {
        return $request->wantsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }
}
