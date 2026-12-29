<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MoveCardRequest;
use App\Http\Requests\StoreCardRequest;
use App\Http\Requests\UpdateCardRequest;
use App\Http\Resources\CardResource;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Services\ActivityLogger;
use App\Services\CardOrdering;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CardController extends Controller
{
    public function __construct(
        private CardOrdering $ordering,
        private ActivityLogger $logger
    ) {
    }

    public function store(StoreCardRequest $request, Column $column)
    {
        $card = $this->ordering->create(
            $column,
            $request->validated(),
            $request->user()
        );

        return (new CardResource($card))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCardRequest $request, Card $card)
    {
        $validated = $request->validated();

        if ($validated === []) {
            return new CardResource($card);
        }

        $card->loadMissing('column');
        $boardId = $card->column->board_id;

        if (array_key_exists('parent_id', $validated) && $validated['parent_id'] !== null) {
            if ((int) $validated['parent_id'] === $card->id) {
                throw ValidationException::withMessages([
                    'parent_id' => ['A work item cannot be its own parent.'],
                ]);
            }

            $parentValid = Card::whereKey($validated['parent_id'])
                ->whereHas('column', fn ($q) => $q->where('board_id', $boardId))
                ->exists();

            if (! $parentValid) {
                throw ValidationException::withMessages([
                    'parent_id' => ['Parent work item must belong to the same board.'],
                ]);
            }

            $visited = [$card->id];
            $cursorId = (int) $validated['parent_id'];
            while ($cursorId !== null) {
                if (in_array($cursorId, $visited, true)) {
                    throw ValidationException::withMessages([
                        'parent_id' => ['Parent relationship cannot form a cycle.'],
                    ]);
                }
                $visited[] = $cursorId;
                $nextParent = Card::whereKey($cursorId)->value('parent_id');
                $cursorId = $nextParent !== null ? (int) $nextParent : null;
            }
        }

        $tracked = [
            'title', 'description', 'type', 'priority',
            'resolution', 'assignee_name', 'reporter_name',
            'start_date', 'due_date', 'parent_id',
        ];

        $changes = [];
        foreach ($tracked as $field) {
            if (! array_key_exists($field, $validated)) {
                continue;
            }
            $old = $field === 'start_date' || $field === 'due_date'
                ? $card->{$field}?->format('Y-m-d')
                : $card->{$field};
            $new = $validated[$field];

            if ((string) ($old ?? '') !== (string) ($new ?? '')) {
                $changes[$field] = [$old, $new];
            }
        }

        if (array_key_exists('due_date', $changes)) {
            $validated['due_soon_reminded_at'] = null;
            $validated['last_overdue_reminded_at'] = null;
        }

        $card->update($validated);

        $cardKey = $card->issue_key ?? ('SP-'.$card->id);
        foreach ($changes as $field => [$old, $new]) {
            $action = $field === 'parent_id' ? 'parent_changed' : 'updated';
            $this->logger->log(
                $boardId,
                $card->id,
                $cardKey,
                $request->user(),
                $action,
                "Updated {$field} on {$cardKey}",
                $field,
                $old !== null ? (string) $old : null,
                $new !== null ? (string) $new : null
            );
        }

        return new CardResource($card->fresh());
    }

    public function destroy(Card $card)
    {
        $this->ordering->delete($card, request()->user());

        return response()->noContent();
    }

    public function move(MoveCardRequest $request, Card $card)
    {
        $validated = $request->validated();

        $card = $this->ordering->move(
            $card,
            (int) $validated['column_id'],
            (int) $validated['position'],
            $request->user()
        );

        return new CardResource($card->loadMissing('column'));
    }

    public function setStatus(Request $request, Card $card)
    {
        $validated = $request->validate([
            'status_key' => ['required', 'string', Rule::in(array_keys(Column::STANDARD_STATUSES))],
            'position' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ]);

        $statusKey = $validated['status_key'];
        $hasExplicitPosition = array_key_exists('position', $validated) && $validated['position'] !== null;
        $requestedPosition = $hasExplicitPosition ? (int) $validated['position'] : null;

        $card = DB::transaction(function () use ($request, $card, $statusKey, $hasExplicitPosition, $requestedPosition) {
            $card = Card::with('column')->findOrFail($card->id);
            $board = Board::whereKey($card->column->board_id)->lockForUpdate()->firstOrFail();

            $targetColumn = Column::where('board_id', $board->id)
                ->where('status_key', $statusKey)
                ->first();

            if (! $targetColumn) {
                $maxPos = (int) (Column::where('board_id', $board->id)->max('position') ?? -1);
                $meta = Column::STANDARD_STATUSES[$statusKey];

                $targetColumn = new Column([
                    'name' => $meta['label'],
                    'position' => $maxPos + 1,
                    'is_done' => $meta['is_done'],
                    'status_key' => $statusKey,
                ]);
                $targetColumn->board_id = $board->id;
                $targetColumn->save();
            }

            // Unchanged status and no explicit reorder position -> no-op (no move, no history)
            if ($card->column_id === $targetColumn->id && ! $hasExplicitPosition) {
                return $card->loadMissing('column');
            }

            $existingCount = Card::where('column_id', $targetColumn->id)
                ->where('id', '!=', $card->id)
                ->count();

            $position = $hasExplicitPosition
                ? min($requestedPosition, $existingCount)
                : $existingCount;

            return $this->ordering->move(
                $card,
                $targetColumn->id,
                $position,
                $request->user()
            )->loadMissing('column');
        }, 3);

        return new CardResource($card);
    }
}
