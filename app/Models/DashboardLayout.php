<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DashboardLayout extends Model
{
    use HasFactory;

    protected $fillable = [
        'board_id',
        'layout_json',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'board_id' => 'integer',
        'layout_json' => 'array',
    ];
}
