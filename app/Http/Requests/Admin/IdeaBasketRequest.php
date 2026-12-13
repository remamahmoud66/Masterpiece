<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

// One click on an insights idea: it becomes a ready-made basket, saved off so the admin can review it.
class IdeaBasketRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'name_ar' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'description_ar' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.5|max:999',
            'product_ids' => 'required|array|min:1|max:10',
            'product_ids.*' => 'integer|exists:products,id',
        ];
    }
}
