<?php

namespace App\Http\Requests\Shop;

use App\Support\JordanRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:80',
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'phone' => ['nullable', JordanRules::PHONE],
            'city' => 'nullable|in:' . implode(',', config('salla.cities')),
            'address' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => JordanRules::phoneMessage()];
    }
}
