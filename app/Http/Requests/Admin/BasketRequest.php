<?php

namespace App\Http\Requests\Admin;

class BasketRequest extends CatalogueRequest
{
    public function rules(): array
    {
        return [
            'basket_type_id' => 'bail|required|integer|exists:basket_types,id',
            'name' => 'required|string|max:120',
            'name_ar' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'description_ar' => 'nullable|string|max:1000',
            'size' => 'required|in:small,medium,large',
            'color' => 'required|string|max:40',
            'min_items' => 'required|integer|min:1|max:50',
            'max_items' => 'required|integer|gte:min_items|max:50',
            'price' => 'required|numeric|min:0|max:999',
            'stock' => 'required|integer|min:0|max:10000',
            'is_active' => 'nullable|boolean',
            'images' => 'nullable|array|max:8',
            'images.*' => self::IMAGE_RULES,
        ];
    }
}
