<?php

namespace App\Services;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CardOrdering
{
    public function __construct(private ActivityLogger $logger)
    {
    }

    public function create(Column $column, array $attributes, User $actor): Card
    {
        return DB::transaction(function () use ($column, $attributes, $actor) {
            $board = Board::whereKey($column->board_id)->lockForUpdate()->firstOrFail();

            if (! empty($attributes['parent_id'])) {
                $parentValid = Card::whereKey($attributes['parent_id'])
                    ->whereHas('column', fn ($q) => $q->where('board_id', $board->id))
                    ->exists();
                if (! $parentValid) {
                    throw ValidationException::withMessages([
                        'parent_id' => ['Parent work item must belong to the same board.'],
                    ]);
                }
            }

            $position = Card::where('column_id', $column->id)->count();
            $number = max(1, (int) $board->next_item_number);
            $prefix = $board->key_prefix ?: Board::generatePrefix($board->name);
            $issueKey = $prefix.'-'.$number;

            $board->key_prefix = $prefix;
            $board->next_item_number = $number + 1;
            $board->save();

            $status = $attributes['status'] ?? $column->name;
            $isDoneCol = (bool) ($column->is_done ?? false);
            $completedAt = ($isDoneCol || Card::isDoneStatus($status)) ? now() : null;
            $resolvedAt = $isDoneCol ? now() : null;

            $card = new Card([
                'title' => $attributes['title'],
                'description' => $attributes['description'] ?? null,
                'position' => $position,
                'issue_key' => $issueKey,
                'type' => $attributes['type'] ?? 'Bug',
                'priority' => $attributes['priority'] ?? 'Medium',
                'status' => $status,
                'resolution' => $attributes['resolution'] ?? null,
                'assignee_name' => $attributes['assignee_name'] ?? null,
                'reporter_name' => $attributes['reporter_name'] ?? $actor->name,
                'start_date' => $attributes['start_date'] ?? null,
                'due_date' => $attributes['due_date'] ?? null,
                'parent_id' => $attributes['parent_id'] ?? null,
                'completed_at' => $completedAt,
                'resolved_at' => $resolvedAt,
            ]);
            $card->column_id = $column->id;
            $card->save();

            $this->logger->log(
                $board->id,
                $card->id,
                $card->issue_key,
                $actor,
                'created',
                "Created {$card->type} {$card->issue_key}: {$card->title}"
            );

            $this->logger->notify(
                $actor->id,
                $board->id,
                $card->id,
                "Created {$card->issue_key}",
                $card->title
            );

            return $card;
        }, 3);
    }

    public function delete(Card $card, User $actor): void
    {
        DB::transaction(function () use ($card, $actor) {
            $card = Card::with('column')->findOrFail($card->id);
            Board::whereKey($card->column->board_id)->lockForUpdate()->first();

            $boardId = $card->column->board_id;
            $columnId = $card->column_id;
            $cardKey = $card->issue_key ?? ('SP-'.$card->id);
            $title = $card->title;

            $this->logger->log(
                $boardId,
                null,
                $cardKey,
                $actor,
                'deleted',
                "Deleted {$cardKey}: {$title}"
            );

            $card->delete();

            $ids = Card::where('column_id', $columnId)
                ->orderBy('position')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $this->renumber($ids);
        }, 3);
    }

    public function move(Card $card, int $targetColumnId, int $position, User $actor): Card
    {
        $card->loadMissing('column');
        $targetColumn = Column::with('board')->find($targetColumnId);

        if (! $targetColumn || $targetColumn->board->user_id !== $actor->id) {
            throw new NotFoundHttpException('Not found.');
        }

        if ($targetColumn->board_id !== $card->column->board_id) {
            throw ValidationException::withMessages([
                'column_id' => ['Cannot move a card to a different board.'],
            ]);
        }

        return DB::transaction(function () use ($card, $targetColumn, $targetColumnId, $position, $actor) {
            Board::whereKey($targetColumn->board_id)->lockForUpdate()->first();

            $card = Card::with('column')->findOrFail($card->id);
            $sourceColumnId = $card->column_id;
            $sourceColumnName = $card->column->name;

            $destIds = Card::where('column_id', $targetColumnId)
                ->where('id', '!=', $card->id)
                ->orderBy('position')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            if ($position > count($destIds)) {
                throw ValidationException::withMessages([
                    'position' => ['The position may not be greater than '.count($destIds).'.'],
                ]);
            }

            array_splice($destIds, $position, 0, [$card->id]);

            $card->column_id = $targetColumnId;
            $card->position = $position;

            if ($sourceColumnId !== $targetColumnId) {
                $targetIsDone = (bool) ($targetColumn->is_done ?? false);
                $card->status = $targetColumn->name;
                $card->completed_at = ($targetIsDone || Card::isDoneStatus($targetColumn->name)) ? ($card->completed_at ?? now()) : null;
                $card->resolved_at = $targetIsDone ? ($card->resolved_at ?? now()) : null;
            }

            $card->save();

            $this->renumber($destIds);

            if ($sourceColumnId !== $targetColumnId) {
                $sourceIds = Card::where('column_id', $sourceColumnId)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->pluck('id')
                    ->all();

                $this->renumber($sourceIds);

                $cardKey = $card->issue_key ?? ('SP-'.$card->id);
                $this->logger->log(
                    $targetColumn->board_id,
                    $card->id,
                    $cardKey,
                    $actor,
                    'moved',
                    "Moved {$cardKey} from {$sourceColumnName} to {$targetColumn->name}",
                    'status',
                    $sourceColumnName,
                    $targetColumn->name
                );
            }

            return $card->fresh();
        }, 3);
    }

    private function renumber(array $ids): void
    {
        foreach ($ids as $index => $id) {
            Card::whereKey($id)->update(['position' => $index]);
        }
    }
}
