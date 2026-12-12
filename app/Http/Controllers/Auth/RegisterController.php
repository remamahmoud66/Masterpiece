<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    // The sign-up page (drawn by React)
    public function show()
    {
        return view('spa');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:120|unique:users,email',
            'phone' => ['required', 'regex:/^07[789]\d{7}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'phone.regex' => __('Enter a Jordanian mobile number like 0791234567.'),
        ]);

        // role is NOT taken from the form: every new account is a customer.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
        ]);

        // Not signed in here: the new customer goes to the login page and signs in with what they just chose.
        // Any page remembered from before (e.g. /favorites they tried to open as a guest) is dropped, so after
        // that login they land on the home page; a ?back= the sign-up was opened with (checkout) is kept for it.
        $request->session()->forget('url.intended');
        $back = (string) $request->input('back', '');
        $onThisSite = str_starts_with($back, '/') && ! str_starts_with($back, '//') && ! str_contains($back, '\\');
        $login = route('login') . ($onThisSite ? '?back=' . rawurlencode($back) : '');

        return $this->goTo($request, redirect()->to($login)->with('success', __('Your account is ready, :name. Log in to continue.', ['name' => $user->name])));
    }
}
