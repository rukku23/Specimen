<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Board extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'key_prefix',
        'next_item_number',
        'is_starred',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'next_item_number' => 'integer',
        'is_starred' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function columns()
    {
        return $this->hasMany(Column::class)->orderBy('position')->orderBy('id');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public static function generatePrefix(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: ['SP'];
        $prefix = '';
        foreach ($words as $word) {
            $ch = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($word, 0, 1)));
            if ($ch !== '') {
                $prefix .= $ch;
            }
        }

        return substr($prefix ?: 'SP', 0, 6);
    }
}
