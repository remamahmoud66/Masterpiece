<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class ProductRequest extends CatalogueRequest
{
    public function rules(): array
    {
        return [
            'category_id' => 'bail|required|integer|exists:categories,id',
            'name' => ['bail', 'required', 'string', 'max:120', Rule::unique('products', 'name')->ignore($this->route('product')?->id)],
            'name_ar' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'description_ar' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.1|max:999',
            'stock' => 'required|integer|min:0|max:10000',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
            'images' => 'nullable|array|max:8',
            'images.*' => self::IMAGE_RULES,
        ];
    }

    public function toSave(): array
    {
        $data = parent::toSave();
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
