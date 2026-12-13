<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\SavesImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReadyMadeRequest;
use App\Models\ReadyMadeBasket;
use Illuminate\Support\Str;

/**
 * Ready-made baskets in the admin. Each one is a finished package bought from outside and sold as one piece:
 * its price, its stock (how many packages are on the shelf), its contents written as a list, and its photos.
 */
class ReadyMadeController extends Controller
{
    use SavesImages;

    public function index()
    {
        $sets = ReadyMadeBasket::with('images')
            ->withCount(['orders as sold' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->latest('id')->get();

        return response()->json(['data' => $sets->map(fn ($s) => $this->present($s))]);
    }

    public function show(ReadyMadeBasket $readyMade)
    {
        return response()->json(['data' => $this->present($readyMade->load('images'))]);
    }

    public function store(ReadyMadeRequest $request)
    {
        $data = $request->toSave();
        $data['slug'] = Str::slug($data['name']) . '-' . Str::lower(Str::random(4));

        $set = ReadyMadeBasket::create($data);
        $this->saveImages($set, $request, 'ready-made');

        return response()->json(['data' => $this->present($set->load('images')), 'message' => __('Ready-made basket added.')], 201);
    }

    public function update(ReadyMadeRequest $request, ReadyMadeBasket $readyMade)
    {
        $readyMade->update($request->toSave());
        $this->saveImages($readyMade, $request, 'ready-made');

        return response()->json(['data' => $this->present($readyMade->load('images')), 'message' => __('Ready-made basket saved.')]);
    }

    public function destroy(ReadyMadeBasket $readyMade)
    {
        $readyMade->delete();

        return response()->json(['message' => __('Ready-made basket deleted.')]);
    }

    private function present(ReadyMadeBasket $set): array
    {
        return [
            'id' => $set->id,
            'name' => $set->name,
            'name_ar' => $set->name_ar,
            'occasion' => $set->occasion,
            'recipients' => $set->recipients ?? [],
            'description' => $set->description,
            'description_ar' => $set->description_ar,
            'price' => (float) $set->price,
            'stock' => $set->stock,
            'is_active' => $set->is_active,
            'sold' => (int) ($set->sold ?? 0),
            'contents' => $set->contents ?? [],
            'pieces' => collect($set->contents ?? [])->sum('quantity'),
            'image' => $set->coverUrl(),
            'images' => $this->imagesList($set),
        ];
    }
}
