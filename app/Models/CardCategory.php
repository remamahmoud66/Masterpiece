<?php

namespace App\Models;

use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;

class CardCategory extends Model
{
    use Localized;

    protected $fillable = ['name', 'name_ar', 'slug', 'sort_order'];

    public function designs()
    {
        return $this->hasMany(CardDesign::class);
    }
}
