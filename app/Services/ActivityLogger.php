<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\User;

class ActivityLogger
{
    public function log(
        int $boardId,
        ?int $cardId,
        ?string $cardKey,
        User $actor,
        string $action,
        string $summary,
        ?string $field = null,
        ?string $oldValue = null,
        ?string $newValue = null
    ): ActivityLog {
        return ActivityLog::create([
            'board_id' => $boardId,
            'card_id' => $cardId,
            'card_key' => $cardKey,
            'user_id' => $actor->id,
            'actor_name' => $actor->name,
            'action' => $action,
            'field' => $field,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }

    public function notify(int $userId, ?int $boardId, ?int $cardId, string $title, ?string $body = null): AppNotification
    {
        return AppNotification::create([
            'user_id' => $userId,
            'board_id' => $boardId,
            'card_id' => $cardId,
            'title' => $title,
            'body' => $body,
            'created_at' => now(),
        ]);
    }
}
