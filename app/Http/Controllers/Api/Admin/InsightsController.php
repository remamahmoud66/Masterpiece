<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Services\AdminInsightsService;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InsightsController extends Controller
{
    public function __construct(private AdminInsightsService $insights) {}

    public function prep(Request $request, GeminiService $gemini)
    {
        $days = min(7, max(1, (int) $request->query('days', 3)));

        $data = $this->insights->prepAndRestock($days);

        return response()->json($data + ['ai' => $this->insights->usedAi, 'ai_key' => $gemini->isEnabled()]);
    }

    public function ideas(GeminiService $gemini)
    {
        $data = $this->insights->basketIdeas();

        return response()->json($data + ['ai' => $this->insights->usedAi, 'ai_key' => $gemini->isEnabled()]);
    }

    // One click: turn an idea into a ready-made basket (saved OFF so the admin can review it).
    public function createFromIdea(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_ar' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'description_ar' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.5|max:999',
            'product_ids' => 'required|array|min:1|max:10',
            'product_ids.*' => 'integer|exists:products,id',
        ]);

        // the idea's products, written out as the package's contents (a package is not linked to the shop's products)
        $products = Product::whereIn('id', $data['product_ids'])->get();
        $contents = $products->map(fn ($p) => ['name' => $p->name, 'name_ar' => $p->name_ar, 'quantity' => 1])->values()->all();

        $set = DB::transaction(function () use ($data, $contents) {
            $set = ReadyMadeBasket::create([
                'name' => $data['name'],
                'name_ar' => $data['name_ar'],
                'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
                'occasion' => 'idea',
                'description' => $data['description'] ?? null,
                'description_ar' => $data['description_ar'] ?? null,
                'price' => $data['price'],
                'contents' => $contents,
                'stock' => 0,
                'is_active' => false,
            ]);

            return $set;
        });

        return response()->json(['message' => __('Draft ready-made basket created. Add a photo and turn it on.'), 'id' => $set->id], 201);
    }
}
