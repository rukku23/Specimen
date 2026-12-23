<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider',
        'status',
        'config_json',
        'encrypted_token',
        'last_checked_at',
    ];

    protected $hidden = [
        'encrypted_token',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'config_json' => 'array',
        'last_checked_at' => 'datetime',
    ];
}
