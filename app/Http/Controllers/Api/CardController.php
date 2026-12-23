<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MoveCardRequest;
use App\Http\Requests\StoreCardRequest;
use App\Http\Requests\UpdateCardRequest;
use App\Http\Resources\CardResource;
use App\Models\Card;
use App\Models\Column;
use App\Services\ActivityLogger;
use App\Services\CardOrdering;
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
        }

        $tracked = [
            'title', 'description', 'type', 'priority', 'status',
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

        if (array_key_exists('resolution', $validated) && in_array(strtolower((string) $validated['resolution']), ['done', 'fixed', 'closed'], true)) {
            $validated['completed_at'] = $card->completed_at ?? now();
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

        return new CardResource($card);
    }
}
