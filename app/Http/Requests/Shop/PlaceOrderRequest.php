<?php

namespace App\Http\Requests\Shop;

use App\Support\JordanRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Checkout: who receives the gift, where and when, and how it is paid. The cart itself comes from the session.
class PlaceOrderRequest extends FormRequest
{
    public function rules(): array
    {
        // "Let them choose": the recipient fills the address and the day from a private link.
        $byRecipient = 'required_unless:delivery_mode,recipient|nullable|';

        return [
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => ['required', JordanRules::PHONE],
            'delivery_mode' => 'nullable|in:address,recipient',
            'city' => $byRecipient . 'in:' . implode(',', config('salla.cities')),
            'area' => $byRecipient . 'string|max:100',
            // the street is needed only when the place is not pinned on the map (the pin tells the driver more than a street name)
            'street' => [Rule::requiredIf(fn () => $this->input('delivery_mode') !== 'recipient' && ! $this->filled('latitude')), 'nullable', 'string', 'max:120'],
            'building' => $byRecipient . 'string|max:30',
            'floor' => 'nullable|string|max:20',
            'address_notes' => 'nullable|string|max:500',
            'latitude' => 'nullable|numeric|between:29,33.5',   // inside Jordan
            'longitude' => 'nullable|numeric|between:34.8,39.5',
            'delivery_date' => $byRecipient . JordanRules::deliveryWindow(),
            'payment_method' => 'required|in:cash,card',
        ];
    }

    public function messages(): array
    {
        return ['recipient_phone.regex' => JordanRules::phoneMessage()];
    }
}
