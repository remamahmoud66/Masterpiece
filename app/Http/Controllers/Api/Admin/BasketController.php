<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\SavesImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BasketRequest;
use App\Models\Basket;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BasketController extends Controller
{
    use SavesImages;

    public function index(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:120']);

        $query = Basket::with('images', 'type')->withCount(['orders as sold' => fn ($q) => $q->where('status', '!=', 'cancelled')]);

        if ($request->filled('search')) {
            $term = Search::contains($request->input('search'));
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('name_ar', 'like', $term));
        }
        if ($request->filled('basket_type_id')) {
            $query->where('basket_type_id', $request->integer('basket_type_id'));
        }

        return response()->json(['data' => $query->orderBy('basket_type_id')->orderBy('price')->get()->map(fn ($b) => $this->present($b))]);
    }

    public function show(Basket $basket)
    {
        return response()->json(['data' => $this->present($basket->load('images', 'type'))]);
    }

    public function store(BasketRequest $request)
    {
        $data = $request->toSave();
        $data['slug'] = Str::slug($data['name']) . '-' . Str::lower(Str::random(4));

        $basket = Basket::create($data);
        $this->saveImages($basket, $request, 'baskets');

        return response()->json(['data' => $this->present($basket->load('images', 'type')), 'message' => __('Basket added.')], 201);
    }

    public function update(BasketRequest $request, Basket $basket)
    {
        $basket->update($request->toSave());
        $this->saveImages($basket, $request, 'baskets');

        return response()->json(['data' => $this->present($basket->load('images', 'type')), 'message' => __('Basket saved.')]);
    }

    public function destroy(Basket $basket)
    {

        $basket->delete();

        return response()->json(['message' => __('Basket deleted.')]);
    }

    private function present(Basket $basket): array
    {
        return [
            'id' => $basket->id,
            'name' => $basket->name,
            'name_ar' => $basket->name_ar,
            'description' => $basket->description,
            'description_ar' => $basket->description_ar,
            'basket_type_id' => $basket->basket_type_id,
            'type' => $basket->type?->localized('name'),
            'size' => $basket->size,
            'color' => $basket->color,
            'min_items' => $basket->min_items,
            'max_items' => $basket->max_items,
            'price' => (float) $basket->price,
            'stock' => $basket->stock,
            'is_active' => $basket->is_active,
            'sold' => (int) ($basket->sold ?? 0),
            'image' => $basket->coverUrl(),
            'images' => $this->imagesList($basket),
        ];
    }
}
