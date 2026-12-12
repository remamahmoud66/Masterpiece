<?php

namespace App\Models\Concerns;

use App\Models\Image;

/**
 * Shared by every model that has a photo gallery (product, basket, card...).
 * $size: 'sm' for grids & thumbnails (light), 'full' for the product page.
 */
trait HasImages
{
    public function images()
    {
        return $this->morphMany(Image::class, 'imageable')->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrls(string $size = 'sm'): array
    {
        return $this->images->map(fn (Image $image) => $image->url($size))->all();
    }

    public function coverUrl(string $size = 'sm'): string
    {
        $first = $this->images->first();

        return $first ? $first->url($size) : asset('images/placeholder.svg');
    }

    /**
     * The piece cut out of its background (transparent WebP), used where the real
     * basket fills up in front of the customer. Optional: null when there is none yet.
     * File: public/images/cutouts/{products|baskets}/{slug}.webp — or {slug}-soft.webp when the backdrop could not be
     * cut cleanly and the photo fades out in a soft oval instead (see cutoutIsSoft()).
     */
    public function cutoutUrl(): ?string
    {
        foreach (['', '-soft'] as $kind) {
            $path = 'images/cutouts/' . $this->getTable() . '/' . $this->slug . $kind . '.webp';
            if (is_file(public_path($path))) {
                return asset($path) . '?v=' . filemtime(public_path($path));
            }
        }

        return null;
    }

    /** A soft oval looks right on the cream table, but inside a real basket a round photo reads better. */
    public function cutoutIsSoft(): bool
    {
        return ! is_file(public_path('images/cutouts/' . $this->getTable() . '/' . $this->slug . '.webp'))
            && is_file(public_path('images/cutouts/' . $this->getTable() . '/' . $this->slug . '-soft.webp'));
    }
}
