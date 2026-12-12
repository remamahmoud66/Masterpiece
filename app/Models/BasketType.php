<?php

namespace App\Models;

use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;

class BasketType extends Model
{
    use Localized;

    protected $fillable = ['name', 'name_ar', 'slug', 'sort_order'];

    public function baskets()
    {
        return $this->hasMany(Basket::class);
    }
}
