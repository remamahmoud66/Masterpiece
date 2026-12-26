<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\SavesImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    use SavesImages;

    public function index(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:120']);

        $query = Product::with('images', 'category')->withSum(['orderItems as sold' => function ($q) {
            $q->whereHas('order', fn ($o) => $o->where('status', '!=', 'cancelled'));
        }], 'quantity');

        if ($request->filled('search')) {
            $term = Search::contains($request->input('search'));
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('name_ar', 'like', $term));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->input('stock') === 'low') {
            $query->where('stock', '<=', 5);
        }

        return response()->json([
            'data' => $query->orderBy('category_id')->orderBy('sort_order')->orderBy('price')->get()->map(fn ($p) => $this->present($p)),
        ]);
    }

    public function show(Product $product)
    {
        $product->load('images', 'category');

        return response()->json(['data' => $this->present($product)]);
    }

    public function store(ProductRequest $request)
    {
        $data = $request->toSave();
        $data['slug'] = $this->uniqueSlug($data['name']);

        $product = Product::create($data);
        $this->saveImages($product, $request, 'products');

        return response()->json(['data' => $this->present($product->load('images', 'category')), 'message' => __('Product added.')], 201);
    }

    public function update(ProductRequest $request, Product $product)
    {
        $data = $request->toSave();
        $product->update($data);
        $this->saveImages($product, $request, 'products');

        return response()->json(['data' => $this->present($product->load('images', 'category')), 'message' => __('Product saved.')]);
    }

    // Soft delete: old orders still show the product name.
    public function destroy(Product $product)
    {

        $product->delete();

        return response()->json(['message' => __('Product deleted.')]);
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'product';
        $base = $slug;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function present(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'name_ar' => $product->name_ar,
            'description' => $product->description,
            'description_ar' => $product->description_ar,
            'category_id' => $product->category_id,
            'category' => $product->category?->localized('name'),
            'price' => (float) $product->price,
            'stock' => $product->stock,
            'sort_order' => $product->sort_order,
            'is_active' => $product->is_active,
            'sold' => (int) ($product->sold ?? 0),
            'image' => $product->coverUrl(),
            'images' => $this->imagesList($product),
        ];
    }
}
