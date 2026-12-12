<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BasketType;
use App\Models\CardCategory;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Three small lists with the same shape (name, name_ar, slug, sort_order):
 *   products  -> categories        baskets -> basket_types        cards -> card_categories
 */
class CategoryController extends Controller
{
    public const GROUPS = ['products', 'baskets', 'cards'];

    private const MODELS = [
        'products' => [Category::class, 'products'],
        'baskets' => [BasketType::class, 'baskets'],
        'cards' => [CardCategory::class, 'designs'],
    ];

    public function index(string $group)
    {
        [$model, $relation] = self::MODELS[$group];

        $rows = $model::withCount($relation)->orderBy('sort_order')->get()->map(fn ($row) => [
            'id' => $row->id,
            'name' => $row->name,
            'name_ar' => $row->name_ar,
            'slug' => $row->slug,
            'icon' => $row->icon ?? null,
            'is_active' => $row->is_active ?? true,
            'sort_order' => $row->sort_order,
            'count' => $row->{$relation . '_count'},
        ]);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, string $group)
    {
        [$model] = self::MODELS[$group];
        $data = $this->validated($request, $group);
        $data['slug'] = Str::slug($data['name']) ?: Str::lower(Str::random(6));

        if ($model::where('slug', $data['slug'])->exists()) {
            $data['slug'] .= '-' . Str::lower(Str::random(3));
        }

        $row = $model::create($data);

        return response()->json(['data' => $row, 'message' => __('Saved.')], 201);
    }

    public function update(Request $request, string $group, int $id)
    {
        [$model] = self::MODELS[$group];
        $row = $model::findOrFail($id);
        $row->update($this->validated($request, $group));

        return response()->json(['data' => $row, 'message' => __('Saved.')]);
    }

    public function destroy(string $group, int $id)
    {
        [$model, $relation] = self::MODELS[$group];
        $row = $model::withCount($relation)->findOrFail($id);

        // The database also protects this (restrictOnDelete), we just explain it nicely.
        if ($row->{$relation . '_count'} > 0) {
            return response()->json(['message' => trans_choice('Move or delete its :count item first.|Move or delete its :count items first.', $row->{$relation . '_count'})], 422);
        }

        $row->delete();

        return response()->json(['message' => __('Deleted.')]);
    }

    private function validated(Request $request, string $group): array
    {
        $rules = [
            'name' => 'required|string|max:80',
            'name_ar' => 'required|string|max:80',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ];

        if ($group === 'products') {
            $rules['icon'] = 'nullable|string|max:40|regex:/^bi-[a-z0-9-]+$/';
            $rules['is_active'] = 'nullable|boolean';
            $rules['is_accessory'] = 'nullable|boolean';
        }

        $data = $request->validate($rules);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($group === 'products') {
            $data['is_active'] = $request->boolean('is_active', true);
            $data['is_accessory'] = $request->boolean('is_accessory');
        }

        return $data;
    }
}
