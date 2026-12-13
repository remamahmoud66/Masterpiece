<?php

namespace App\Http\Requests\Shop;

use App\Services\CardDesignerService;
use Illuminate\Foundation\Http\FormRequest;

// The card in the cart: a template card (card_design_id) or an AI card (source=ai + design).
class CartCardRequest extends FormRequest
{
    // A real colour only: it is written into the SVG.
    private const COLOUR = ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'];

    public function rules(): array
    {
        return [
            'source' => 'required|in:template,ai',
            'card_design_id' => 'required_if:source,template|nullable|integer|exists:card_designs,id',
            'sender_name' => 'nullable|string|max:80',
            'message' => 'nullable|string|max:400',
            'drawing' => 'nullable|string|max:3000000',
            'design' => 'required_if:source,ai|nullable|array',
            'design.paper' => self::COLOUR,
            'design.ink' => self::COLOUR,
            'design.accent' => self::COLOUR,
            'design.motif' => 'nullable|in:custom,' . implode(',', CardDesignerService::MOTIFS),
            'design.drawing' => 'nullable|string|max:40000',
            'design.border' => 'nullable|in:' . implode(',', CardDesignerService::BORDERS),
            'design.layout' => 'nullable|in:' . implode(',', CardDesignerService::LAYOUTS),
            'design.pattern' => 'nullable|in:' . implode(',', CardDesignerService::PATTERNS),
            'design.font' => 'nullable|in:' . implode(',', CardDesignerService::FONTS),
            'design.headline' => 'nullable|string|max:40',
        ];
    }
}
