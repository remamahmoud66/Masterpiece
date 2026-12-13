<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

// A category of products, baskets or cards ({group} in the address). Product categories also have an icon and two switches.
class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'name' => 'required|string|max:80',
            'name_ar' => 'required|string|max:80',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ];

        if ($this->forProducts()) {
            $rules['icon'] = 'nullable|string|max:40|regex:/^bi-[a-z0-9-]+$/';
            $rules['is_active'] = 'nullable|boolean';
            $rules['is_accessory'] = 'nullable|boolean';
        }

        return $rules;
    }

    public function toSave(): array
    {
        $data = $this->validated();
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($this->forProducts()) {
            $data['is_active'] = $this->boolean('is_active', true);
            $data['is_accessory'] = $this->boolean('is_accessory');
        }

        return $data;
    }

    private function forProducts(): bool
    {
        return $this->route('group') === 'products';
    }
}
