<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\SavesImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CardDesignRequest;
use App\Models\CardDesign;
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

    public function store(CardDesignRequest $request)
    {
        $data = $request->toSave();
        $data['slug'] = Str::slug($data['name']) . '-' . Str::lower(Str::random(4));

        $card = CardDesign::create($data);
        $this->saveImages($card, $request, 'card-designs');

        return response()->json(['data' => $this->present($card->load('images', 'category')), 'message' => __('Card added.')], 201);
    }

    public function update(CardDesignRequest $request, CardDesign $card)
    {
        $card->update($request->toSave());
        $this->saveImages($card, $request, 'card-designs');

        return response()->json(['data' => $this->present($card->load('images', 'category')), 'message' => __('Card saved.')]);
    }

    public function destroy(CardDesign $card)
    {
        $card->delete();

        return response()->json(['message' => __('Card deleted.')]);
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
