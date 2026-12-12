<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ReadyMadeBasket;

// GET /api/home: what the home page shows (the ready-made shelf and the "build your own" categories).
class HomeController extends Controller
{
    public function __invoke()
    {
        $readyMade = ReadyMadeBasket::with('images')
            ->where('is_active', true)
            ->latest('id')
            ->take(6)
            ->get()
            ->map(fn ($set) => $set->toCard() + ['occasion_label' => __('gift_occasion.' . $set->occasion)]);

        $categories = Category::where('is_active', true)
            ->with(['products' => fn ($q) => $q->available()->with('images')->orderBy('sort_order')->orderBy('price')])
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($category) => [
                'slug' => $category->slug,
                'name' => $category->localized('name'),
                'count' => $category->products->count(),
                'products' => $category->products->take(5)->map(fn ($p) => [
                    'slug' => $p->slug,
                    'name' => $p->localized('name'),
                    'price' => (float) $p->price,
                    'image' => $p->coverUrl(),
                ])->values(),
            ]);

        return response()->json(['ready_made' => $readyMade, 'categories' => $categories]);
    }
}
