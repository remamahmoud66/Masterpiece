<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Uses Laravel's default password_reset_tokens table to keep the HASHED 6-digit code.
class PasswordResetToken extends Model
{
    protected $primaryKey = 'email';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['email', 'token', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
