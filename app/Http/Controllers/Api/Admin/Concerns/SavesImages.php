<?php

namespace App\Http\Controllers\Api\Admin\Concerns;

use App\Http\Requests\Admin\CatalogueRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

// Saves uploaded photos (field "images[]") for any model that uses HasImages.
trait SavesImages
{
    protected const IMAGE_RULES = CatalogueRequest::IMAGE_RULES;

    protected function saveImages(Model $model, Request $request, string $folder): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $next = (int) $model->images()->max('sort_order') + 1;

        foreach ($request->file('images') as $file) {
            $model->images()->create([
                'path' => $file->store($folder, 'public'),
                'sort_order' => $next++,
            ]);
        }
    }

    protected function imagesList(Model $model): array
    {
        return $model->images->map(fn ($image) => ['id' => $image->id, 'url' => $image->url()])->all();
    }
}
