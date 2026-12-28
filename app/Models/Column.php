<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Column extends Model
{
    use HasFactory;

    public const STATUS_TODO = 'todo';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_DONE = 'done';

    public const STANDARD_STATUSES = [
        self::STATUS_TODO => ['label' => 'To Do', 'is_done' => false],
        self::STATUS_IN_PROGRESS => ['label' => 'In Progress', 'is_done' => false],
        self::STATUS_IN_REVIEW => ['label' => 'In Review', 'is_done' => false],
        self::STATUS_DONE => ['label' => 'Done', 'is_done' => true],
    ];

    protected $fillable = [
        'name',
        'position',
        'is_done',
        'status_key',
    ];

    protected $casts = [
        'board_id' => 'integer',
        'position' => 'integer',
        'is_done' => 'boolean',
    ];

    public function board()
    {
        return $this->belongsTo(Board::class);
    }

    public function cards()
    {
        return $this->hasMany(Card::class)->orderBy('position')->orderBy('id');
    }
}
