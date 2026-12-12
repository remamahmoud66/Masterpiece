<?php

namespace App\Models;

use App\Models\Concerns\HasImages;
use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Basket extends Model
{
    use HasImages, Localized, SoftDeletes;

    protected $fillable = [
        'basket_type_id', 'name', 'name_ar', 'slug', 'description', 'description_ar',
        'size', 'color', 'min_items', 'max_items', 'price', 'stock', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function type()
    {
        return $this->belongsTo(BasketType::class, 'basket_type_id');
    }

    public function readyMadeBaskets()
    {
        return $this->hasMany(ReadyMadeBasket::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function favorites()
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }

    // Visible to customers: active and in stock.
    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)->where('stock', '>', 0);
    }

    // Used by the JS builder and the API.
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->localized('name'),
            'description' => $this->localized('description'),
            'type' => $this->type?->localized('name'),
            'size' => $this->size,
            'color' => $this->color,
            'min_items' => $this->min_items,
            'max_items' => $this->max_items,
            'price' => (float) $this->price,
            'stock' => $this->stock,
            'images' => $this->imageUrls(),
        ];
    }
}
