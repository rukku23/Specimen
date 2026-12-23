<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BoardForm extends Model
{
    use HasFactory;

    protected $fillable = [
        'board_id',
        'template',
        'title',
        'description',
        'target_column_id',
        'fields_json',
    ];

    protected $casts = [
        'board_id' => 'integer',
        'target_column_id' => 'integer',
        'fields_json' => 'array',
    ];
}
