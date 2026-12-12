<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Product;
use App\Support\Search;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    // GET /api/baskets?type=wicker&min=4&max=9&sort=price
    public function baskets(Request $request)
    {
        $request->validate([
            'type' => 'nullable|string|max:40',
            'items' => 'nullable|integer|min:1|max:30',
            'min' => 'nullable|integer|min:1|max:30',
            'max' => 'nullable|integer|min:1|max:50',
            'sort' => 'nullable|in:price,-price,capacity',
        ]);

        $query = Basket::available()->with('images', 'type');

        if ($request->filled('type')) {
            $query->whereHas('type', fn ($q) => $q->where('slug', $request->input('type')));
        }

        // "From 4 to 9 pieces": baskets whose capacity range overlaps the wanted range.
        if ($request->filled('min') || $request->filled('max')) {
            $query->where('max_items', '>=', $request->integer('min', 1))
                ->where('min_items', '<=', $request->integer('max', 50));
        }

        // "I want to put N products": baskets whose capacity includes N.
        if ($request->filled('items')) {
            $query->where('min_items', '<=', $request->integer('items'))
                ->where('max_items', '>=', $request->integer('items'));
        }

        match ($request->input('sort')) {
            '-price' => $query->orderByDesc('price'),
            'capacity' => $query->orderBy('max_items'),
            default => $query->orderBy('price'),
        };

        return response()->json([
            'data' => $query->get()->map->toCard(),
        ]);
    }

    // GET /api/products?category=coffee&search=honey
    public function products(Request $request)
    {
        $request->validate([
            'category' => 'nullable|string|max:40',
            'search' => 'nullable|string|max:60',
        ]);

        $query = Product::available()->with('images', 'category');

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->input('category')));
        }

        if ($request->filled('search')) {
            $term = Search::contains($request->input('search'));
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('name_ar', 'like', $term));
        }

        return response()->json([
            'data' => $query->orderBy('category_id')->orderBy('sort_order')->orderBy('price')->get()->map->toCard(),
        ]);
    }

    // GET /api/cards?category=birthday
    public function cards(Request $request)
    {
        $query = CardDesign::where('is_active', true)->with('images', 'category');

        if ($request->filled('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->input('category')));
        }

        return response()->json([
            'data' => $query->orderBy('price')->get()->map->toCard(),
        ]);
    }
}
