<?php

namespace App\Models;

use App\Models\Concerns\HasImages;
use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CardDesign extends Model
{
    use HasImages, Localized, SoftDeletes;

    protected $fillable = [
        'card_category_id', 'name', 'name_ar', 'slug', 'price',
        'paper_color', 'ink_color', 'design', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:3',
        'design' => 'array',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(CardCategory::class, 'card_category_id');
    }

    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->localized('name'),
            'category' => $this->category?->localized('name'),
            'category_slug' => $this->category?->slug,
            'price' => (float) $this->price,
            'paper_color' => $this->paper_color,
            'ink_color' => $this->ink_color,
            'design' => $this->design,
            'images' => $this->imageUrls(),
        ];
    }
}
