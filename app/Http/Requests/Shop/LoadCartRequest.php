<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

// A basket suggested by the gift assistant: {basket_id, items: [{id, quantity}]}.
class LoadCartRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'basket_id' => 'required|integer|exists:baskets,id',
            'items' => 'required|array|max:20',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:10',
        ];
    }
}
