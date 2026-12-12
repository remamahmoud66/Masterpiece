<?php

namespace App\Models;

use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use Localized;

    protected $fillable = ['name', 'name_ar', 'slug', 'icon', 'is_accessory', 'sort_order', 'is_active'];

    protected $casts = [
        'is_accessory' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
