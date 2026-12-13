<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

// The admin's catalogue forms (product, basket, card, ready-made). Admin access is checked by the route.
abstract class CatalogueRequest extends FormRequest
{
    public const IMAGE_RULES = 'image|mimes:jpg,jpeg,png,webp|max:4096';

    // What the controller saves: the checked fields, with the photos (saved apart) left out and the switch read as true/false.
    public function toSave(): array
    {
        $data = $this->validated();
        unset($data['images']);
        $data['is_active'] = $this->boolean('is_active');

        return $data;
    }
}
