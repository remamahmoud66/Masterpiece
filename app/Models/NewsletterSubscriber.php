<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    protected $fillable = ['email', 'locale', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
