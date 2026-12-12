<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\SavesImages;
use App\Http\Controllers\Controller;
use App\Models\CardDesign;
use App\Services\CardDesignerService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CardDesignController extends Controller
{
    use SavesImages;

    public function index(Request $request)
    {
        $query = CardDesign::with('images', 'category');
        if ($request->filled('card_category_id')) {
            $query->where('card_category_id', $request->integer('card_category_id'));
        }

        return response()->json(['data' => $query->orderBy('card_category_id')->get()->map(fn ($c) => $this->present($c))]);
    }

    public function show(CardDesign $card)
    {
        return response()->json(['data' => $this->present($card->load('images', 'category'))]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['name']) . '-' . Str::lower(Str::random(4));

        $card = CardDesign::create($data);
        $this->saveImages($card, $request, 'card-designs');

        return response()->json(['data' => $this->present($card->load('images', 'category')), 'message' => __('Card added.')], 201);
    }

    public function update(Request $request, CardDesign $card)
    {
        $card->update($this->validated($request));
        $this->saveImages($card, $request, 'card-designs');

        return response()->json(['data' => $this->present($card->load('images', 'category')), 'message' => __('Card saved.')]);
    }

    public function destroy(CardDesign $card)
    {
        $card->delete();

        return response()->json(['message' => __('Card deleted.')]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'card_category_id' => 'required|exists:card_categories,id',
            'name' => 'required|string|max:120',
            'name_ar' => 'required|string|max:120',
            'price' => 'required|numeric|min:0|max:99',
            'paper_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'ink_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'motif' => 'nullable|in:' . implode(',', CardDesignerService::MOTIFS),
            'layout' => 'nullable|in:' . implode(',', CardDesignerService::LAYOUTS),
            'font' => 'nullable|in:' . implode(',', CardDesignerService::FONTS),
            'headline' => 'nullable|string|max:40',
            'headline_ar' => 'nullable|string|max:40',
            'is_active' => 'nullable|boolean',
            'images' => 'nullable|array|max:6',
            'images.*' => self::IMAGE_RULES,
        ]);
        // The animated drawing recipe (see resources/react/cards/renderCard.js).
        $data['design'] = [
            'paper' => $data['paper_color'], 'ink' => $data['ink_color'], 'accent' => $data['accent_color'] ?? '#B8532F',
            'motif' => $data['motif'] ?? 'confetti', 'layout' => $data['layout'] ?? 'classic', 'font' => $data['font'] ?? 'serif',
            'pattern' => 'grain', 'border' => ($data['layout'] ?? '') === 'frame' ? 'double' : 'wavy',
            'headline' => $data['headline'] ?? $data['name'], 'headline_ar' => $data['headline_ar'] ?? $data['name_ar'],
        ];
        unset($data['images'], $data['accent_color'], $data['motif'], $data['layout'], $data['font'], $data['headline'], $data['headline_ar']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function present(CardDesign $card): array
    {
        return [
            'id' => $card->id,
            'name' => $card->name,
            'name_ar' => $card->name_ar,
            'card_category_id' => $card->card_category_id,
            'category' => $card->category?->localized('name'),
            'price' => (float) $card->price,
            'paper_color' => $card->paper_color,
            'ink_color' => $card->ink_color,
            'accent_color' => $card->design['accent'] ?? '#B8532F',
            'motif' => $card->design['motif'] ?? 'confetti',
            'layout' => $card->design['layout'] ?? 'classic',
            'font' => $card->design['font'] ?? 'serif',
            'headline' => $card->design['headline'] ?? '',
            'headline_ar' => $card->design['headline_ar'] ?? '',
            'design' => $card->design,
            'is_active' => $card->is_active,
            'image' => $card->coverUrl(),
            'images' => $this->imagesList($card),
        ];
    }
}
