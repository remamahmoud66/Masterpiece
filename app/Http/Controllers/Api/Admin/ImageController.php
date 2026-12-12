<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\SavesImages;
use App\Http\Controllers\Controller;
use App\Models\Image;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    use SavesImages;

    // POST /api/admin/images/{type}/{id}  (images[] files)
    public function store(Request $request, string $type, int $id)
    {
        $request->validate([
            'images' => 'required|array|max:8',
            'images.*' => self::IMAGE_RULES,
        ]);

        $model = Relation::getMorphedModel($type)::findOrFail($id);
        $this->saveImages($model, $request, str_replace('_', '-', $type) . 's');

        return response()->json(['images' => $this->imagesList($model->load('images')), 'message' => __('Photos uploaded.')], 201);
    }

    public function destroy(Image $image)
    {
        // Seeded demo pictures live in /public, uploaded ones in storage.
        if (! str_starts_with($image->path, 'images/')) {
            Storage::disk('public')->delete($image->path);
        }
        $image->delete();

        return response()->json(['message' => __('Photo removed.')]);
    }
}
