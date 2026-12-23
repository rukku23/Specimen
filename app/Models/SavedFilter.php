<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SavedFilter extends Model
{
    use HasFactory;

    protected $fillable = [
        'board_id',
        'name',
        'query_json',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'board_id' => 'integer',
        'query_json' => 'array',
    ];
}
