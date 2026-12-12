<?php

namespace App\Models;

use App\Models\Concerns\HasImages;
use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReadyMadeBasket extends Model
{
    use HasImages, Localized, SoftDeletes;

    protected $fillable = [
        'basket_id', 'name', 'name_ar', 'slug', 'occasion', 'recipients',
        'description', 'description_ar', 'contents', 'price', 'stock', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:3',
        'stock' => 'integer',
        'is_active' => 'boolean',
        'recipients' => 'array',
        'contents' => 'array',
    ];

    /** Who a ready-made gift can be for (the gift guide filter on the ready-made page). */
    public const RECIPIENTS = ['mum', 'her', 'him', 'partner', 'friend', 'family', 'colleague'];

    /*
     * A ready-made basket is a finished package bought from outside and sold as ONE piece:
     * its own price and stock, and its contents written as a list (contents = [{name, name_ar, quantity}]),
     * not linked to the shop's products. basket_id is an old, optional link and is not used to sell it.
     */

    public function basket()
    {
        return $this->belongsTo(Basket::class);
    }

    public function favorites()
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** What is inside, in the visitor's language: [['name' => …, 'quantity' => …], …] */
    public function contentList(): array
    {
        $ar = app()->getLocale() === 'ar';

        return collect($this->contents ?? [])->map(fn ($c) => [
            'name' => ($ar && ! empty($c['name_ar'])) ? $c['name_ar'] : ($c['name'] ?? ''),
            'quantity' => (int) ($c['quantity'] ?? 1),
        ])->filter(fn ($c) => $c['name'] !== '')->values()->all();
    }

    // It can be ordered while it is shown and at least one package is left.
    public function isAvailable(): bool
    {
        return $this->is_active && $this->stock > 0;
    }

    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->localized('name'),
            'description' => $this->localized('description'),
            'occasion' => $this->occasion,
            'price' => (float) $this->price,
            'items' => $this->contentList(),
            'images' => $this->imageUrls(),
            'stock' => $this->stock,
            'available' => $this->isAvailable(),
        ];
    }
}
