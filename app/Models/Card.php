<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    use HasFactory;

    public const TYPES = ['Bug', 'Task', 'Feature', 'Story', 'Epic', 'Subtask'];
    public const PRIORITIES = ['Critical', 'High', 'Medium', 'Low', 'Highest', 'Lowest'];

    protected $fillable = [
        'title',
        'description',
        'position',
        'issue_key',
        'type',
        'priority',
        'status',
        'resolution',
        'assignee_name',
        'reporter_name',
        'start_date',
        'due_date',
        'parent_id',
        'completed_at',
        'resolved_at',
    ];

    protected $casts = [
        'column_id' => 'integer',
        'position' => 'integer',
        'parent_id' => 'integer',
        'start_date' => 'date:Y-m-d',
        'due_date' => 'date:Y-m-d',
        'completed_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function column()
    {
        return $this->belongsTo(Column::class);
    }

    public function parent()
    {
        return $this->belongsTo(Card::class, 'parent_id');
    }

    public static function isDoneStatus(?string $status): bool
    {
        if (! $status) {
            return false;
        }
        $normalized = strtolower(trim($status));

        return in_array($normalized, ['done', 'completed', 'closed', 'verified', 'resolved'], true);
    }
}
