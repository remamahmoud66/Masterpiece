<?php

namespace App\Http\Requests\Admin;

use App\Models\ReadyMadeBasket;

class ReadyMadeRequest extends CatalogueRequest
{
    // The lists come as JSON text when the form also sends photos (FormData).
    protected function prepareForValidation(): void
    {
        foreach (['contents', 'recipients'] as $list) {
            if (is_string($this->input($list))) {
                $this->merge([$list => json_decode($this->input($list), true) ?: []]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'name_ar' => 'required|string|max:120',
            'occasion' => 'required|string|max:60',
            'recipients' => 'nullable|array',
            'recipients.*' => 'in:' . implode(',', ReadyMadeBasket::RECIPIENTS),
            'description' => 'nullable|string|max:1000',
            'description_ar' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.5|max:999',
            'stock' => 'required|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'contents' => 'required|array|min:1|max:30',
            'contents.*.name' => 'required|string|max:120',
            'contents.*.name_ar' => 'nullable|string|max:120',
            'contents.*.quantity' => 'required|integer|min:1|max:99',
            'images' => 'nullable|array|max:8',
            'images.*' => self::IMAGE_RULES,
        ];
    }

    // Keep only the three known keys of every line, trimmed.
    public function toSave(): array
    {
        $data = parent::toSave();
        $data['contents'] = collect($data['contents'])->map(fn ($c) => [
            'name' => trim($c['name']),
            'name_ar' => trim((string) ($c['name_ar'] ?? '')),
            'quantity' => (int) $c['quantity'],
        ])->values()->all();

        return $data;
    }
}
