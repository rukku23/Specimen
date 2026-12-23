<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'board_id',
        'card_id',
        'card_key',
        'user_id',
        'actor_name',
        'action',
        'field',
        'old_value',
        'new_value',
        'summary',
        'created_at',
    ];

    protected $casts = [
        'board_id' => 'integer',
        'card_id' => 'integer',
        'user_id' => 'integer',
        'created_at' => 'datetime',
    ];
}
