<?php

namespace App\Http\Requests\Admin;

use App\Services\CardDesignerService;

class CardDesignRequest extends CatalogueRequest
{
    private const COLOUR = 'regex:/^#[0-9a-fA-F]{6}$/';

    public function rules(): array
    {
        return [
            'card_category_id' => 'bail|required|integer|exists:card_categories,id',
            'name' => 'required|string|max:120',
            'name_ar' => 'required|string|max:120',
            'price' => 'required|numeric|min:0|max:99',
            'paper_color' => ['required', self::COLOUR],
            'ink_color' => ['required', self::COLOUR],
            'accent_color' => ['nullable', self::COLOUR],
            'motif' => 'nullable|in:' . implode(',', CardDesignerService::MOTIFS),
            'layout' => 'nullable|in:' . implode(',', CardDesignerService::LAYOUTS),
            'font' => 'nullable|in:' . implode(',', CardDesignerService::FONTS),
            'headline' => 'nullable|string|max:40',
            'headline_ar' => 'nullable|string|max:40',
            'is_active' => 'nullable|boolean',
            'images' => 'nullable|array|max:6',
            'images.*' => self::IMAGE_RULES,
        ];
    }

    // The colours and choices become the animated drawing recipe (see resources/react/cards/renderCard.js).
    public function toSave(): array
    {
        $data = parent::toSave();
        $data['design'] = [
            'paper' => $data['paper_color'], 'ink' => $data['ink_color'], 'accent' => $data['accent_color'] ?? '#B8532F',
            'motif' => $data['motif'] ?? 'confetti', 'layout' => $data['layout'] ?? 'classic', 'font' => $data['font'] ?? 'serif',
            'pattern' => 'grain', 'border' => ($data['layout'] ?? '') === 'frame' ? 'double' : 'wavy',
            'headline' => $data['headline'] ?? $data['name'], 'headline_ar' => $data['headline_ar'] ?? $data['name_ar'],
        ];
        unset($data['accent_color'], $data['motif'], $data['layout'], $data['font'], $data['headline'], $data['headline_ar']);

        return $data;
    }
}
