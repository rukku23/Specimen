<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'board_id',
        'card_id',
        'title',
        'body',
        'read_at',
        'created_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'board_id' => 'integer',
        'card_id' => 'integer',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
    ];
}
