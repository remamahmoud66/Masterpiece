<?php

namespace App\Models;

use App\Models\Concerns\HasImages;
use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasImages, Localized, SoftDeletes;

    protected $fillable = [
        'category_id', 'name', 'name_ar', 'slug', 'description', 'description_ar',
        'price', 'stock', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:3',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function favorites()
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereHas('category', fn ($q) => $q->where('is_active', true));
    }

    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->localized('name'),
            'description' => $this->localized('description'),
            'category' => $this->category?->localized('name'),
            'category_slug' => $this->category?->slug,
            'price' => (float) $this->price,
            'stock' => $this->stock,
            'images' => $this->imageUrls(),
        ];
    }
}
