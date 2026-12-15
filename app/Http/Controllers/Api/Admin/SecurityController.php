<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Two-step sign-in for the signed-in admin (the page /admin/security).
 * Turning it on: a new key is made and shown as a QR code -> the admin scans it -> types the first code -> on.
 * The new key waits on the account (encrypted) but does nothing until that first code proves the app has it:
 * only two_factor_confirmed_at turns the second step on.
 */
class SecurityController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(['enabled' => $request->user()->hasTwoFactor()]);
    }

    // Step 1: a new key, waiting on the account until it is confirmed
    public function start(Request $request)
    {
        if ($request->user()->hasTwoFactor()) {   // never replace the key of a phone already in use
            throw ValidationException::withMessages(['code' => __('Two-step sign-in is already on.')]);
        }
        $secret = TwoFactor::newSecret();
        $request->user()->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => null])->save();

        return response()->json(['secret' => $secret, 'qr' => TwoFactor::qrText($request->user()->email, $secret)]);
    }

    // Step 2: the first code from the app turns it on
    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $secret = $request->user()->hasTwoFactor() ? null : $request->user()->two_factor_secret;

        if (! $secret || ! TwoFactor::verify($request->user(), $secret, $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('The code is not correct. Check the app and try again.')]);
        }

        $request->user()->forceFill(['two_factor_confirmed_at' => now()])->save();

        return response()->json(['enabled' => true, 'message' => __('Two-step sign-in is on.')]);
    }

    // Turning it off needs the password again (an open laptop is not enough)
    public function destroy(Request $request)
    {
        $request->validate(['password' => 'required|string']);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => __('The password is not correct.')]);
        }

        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();

        return response()->json(['enabled' => false, 'message' => __('Two-step sign-in is off.')]);
    }
}
