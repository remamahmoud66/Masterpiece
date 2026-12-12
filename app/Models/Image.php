<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Image extends Model
{
    protected $fillable = ['path', 'sort_order'];

    public function imageable()
    {
        return $this->morphTo();
    }

    /**
     * Public URL of the picture.
     * $size = 'sm' gives the light version used in grids and thumbnails
     * (our catalogue photos have a "-sm.webp" twin; uploads fall back to the original).
     */
    public function url(string $size = 'full'): string
    {
        $path = $this->path;

        if ($size === 'sm' && str_starts_with($path, 'images/photos/') && str_ends_with($path, '.webp')) {
            $small = substr($path, 0, -5) . '-sm.webp';
            if (file_exists(public_path($small))) {
                $path = $small;
            }
        }

        if (str_starts_with($path, 'images/')) {
            // ?v= changes when the file changes, so a replaced photo shows at once (no stale browser cache)
            return asset($path) . (file_exists(public_path($path)) ? '?v=' . filemtime(public_path($path)) : '');
        }

        return asset('storage/' . $path);
    }

    /** Two columns of gift pictures that glide beside the login and sign-up forms (ready-made gifts first). */
    public static function authColumns(): array
    {
        $pictures = static::whereIn('imageable_type', ['ready_made', 'basket'])
            ->where('sort_order', 0)
            ->get()
            ->sortByDesc(fn (Image $image) => $image->imageable_type === 'ready_made')
            ->take(12)
            ->map(fn (Image $image) => $image->url());

        return [$pictures->slice(0, 6)->values(), $pictures->slice(6)->values()];
    }
}
