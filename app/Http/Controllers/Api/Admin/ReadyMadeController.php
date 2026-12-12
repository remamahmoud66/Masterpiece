<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\SavesImages;
use App\Http\Controllers\Controller;
use App\Models\ReadyMadeBasket;
use Illuminate\Http\Request;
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

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['name']) . '-' . Str::lower(Str::random(4));

        $set = ReadyMadeBasket::create($data);
        $this->saveImages($set, $request, 'ready-made');

        return response()->json(['data' => $this->present($set->load('images')), 'message' => __('Ready-made basket added.')], 201);
    }

    public function update(Request $request, ReadyMadeBasket $readyMade)
    {
        $readyMade->update($this->validated($request));
        $this->saveImages($readyMade, $request, 'ready-made');

        return response()->json(['data' => $this->present($readyMade->load('images')), 'message' => __('Ready-made basket saved.')]);
    }

    public function destroy(ReadyMadeBasket $readyMade)
    {
        $readyMade->delete();

        return response()->json(['message' => __('Ready-made basket deleted.')]);
    }

    private function validated(Request $request): array
    {
        // lists come as JSON text when the form also sends photos (FormData)
        foreach (['contents', 'recipients'] as $list) {
            if (is_string($request->input($list))) {
                $request->merge([$list => json_decode($request->input($list), true) ?: []]);
            }
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_ar' => 'required|string|max:120',
            'occasion' => 'required|string|max:60',
            'recipients' => 'nullable|array',
            'recipients.*' => 'in:' . implode(',', ReadyMadeBasket::RECIPIENTS),
            'description' => 'nullable|string|max:1000',
            'description_ar' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0.5|max:999',
            'stock' => 'required|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'contents' => 'required|array|min:1|max:30',
            'contents.*.name' => 'required|string|max:120',
            'contents.*.name_ar' => 'nullable|string|max:120',
            'contents.*.quantity' => 'required|integer|min:1|max:99',
            'images' => 'nullable|array|max:8',
            'images.*' => self::IMAGE_RULES,
        ]);

        // keep only the three known keys of every line, trimmed
        $data['contents'] = collect($data['contents'])->map(fn ($c) => [
            'name' => trim($c['name']),
            'name_ar' => trim((string) ($c['name_ar'] ?? '')),
            'quantity' => (int) $c['quantity'],
        ])->values()->all();

        unset($data['images']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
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
