<?php

namespace App\Http\Requests\Shop;

use App\Support\JordanRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:120|unique:users,email',
            'phone' => ['required', JordanRules::PHONE],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => JordanRules::phoneMessage()];
    }
}
