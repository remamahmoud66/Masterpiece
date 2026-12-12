<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    // Short names stored in favoritable_type (see AppServiceProvider morph map).
    public const TYPES = [
        'product' => Product::class,
        'basket' => Basket::class,
        'ready_made' => ReadyMadeBasket::class,
    ];

    protected $fillable = ['user_id', 'favoritable_type', 'favoritable_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function favoritable()
    {
        return $this->morphTo();
    }
}
