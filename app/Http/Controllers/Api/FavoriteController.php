<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $favorites = $request->user()->favorites()
            ->with('favoritable.images')
            ->latest()
            ->get()
            ->filter(fn ($f) => $f->favoritable !== null) // skip deleted items
            ->map(function (Favorite $favorite) {
                $item = $favorite->favoritable;
                $type = $favorite->favoritable_type;

                return [
                    'id' => $favorite->id,
                    'type' => $type,
                    'item_id' => $item->id,
                    'name' => $item->localized('name'),
                    'price' => (float) $item->price,
                    'image' => $item->coverUrl(),
                    'url' => match ($type) {
                        'product' => route('shop.product', $item),
                        'basket' => route('shop.baskets') . '?focus=' . $item->slug,
                        default => route('home') . '#ready-made',
                    },
                ];
            })
            ->values();

        return response()->json(['data' => $favorites]);
    }

    // POST /api/favorites {type, id}  -> adds it, or removes it if already there
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:' . implode(',', array_keys(Favorite::TYPES)),
            'id' => 'required|integer|min:1',
        ]);

        $model = Favorite::TYPES[$data['type']];
        $model::findOrFail($data['id']);

        $existing = $request->user()->favorites()
            ->where('favoritable_type', $data['type'])
            ->where('favoritable_id', $data['id'])
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['favorited' => false]);
        }

        $request->user()->favorites()->create([
            'favoritable_type' => $data['type'],
            'favoritable_id' => $data['id'],
        ]);

        return response()->json(['favorited' => true], 201);
    }

    public function destroy(Request $request, Favorite $favorite)
    {
        abort_unless($favorite->user_id === $request->user()->id, 404);
        $favorite->delete();

        return response()->json(['message' => __('Removed from favorites.')]);
    }
}
