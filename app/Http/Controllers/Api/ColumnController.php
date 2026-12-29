<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreColumnRequest;
use App\Http\Requests\UpdateColumnRequest;
use App\Http\Resources\ColumnResource;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Services\ColumnOrdering;
use Illuminate\Support\Facades\DB;

class ColumnController extends Controller
{
    public function __construct(private ColumnOrdering $ordering)
    {
    }

    public function store(StoreColumnRequest $request, Board $board)
    {
        $column = $this->ordering->create($board, $request->validated('name'));
        if ($request->has('is_done')) {
            $column->update(['is_done' => (bool) $request->validated('is_done')]);
        }

        return (new ColumnResource($column))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateColumnRequest $request, Column $column)
    {
        $validated = $request->validated();

        $column = DB::transaction(function () use ($column, $validated) {
            $column = $this->ordering->update(
                $column,
                $validated['name'] ?? null,
                array_key_exists('position', $validated) ? (int) $validated['position'] : null
            );

            if (array_key_exists('is_done', $validated)) {
                $isDone = (bool) $validated['is_done'];
                $column->update(['is_done' => $isDone]);

                if ($isDone) {
                    $now = now();
                    Card::where('column_id', $column->id)
                        ->whereNull('completed_at')
                        ->update(['completed_at' => $now]);
                    Card::where('column_id', $column->id)
                        ->whereNull('resolved_at')
                        ->update(['resolved_at' => $now]);
                } else {
                    Card::where('column_id', $column->id)
                        ->update(['completed_at' => null, 'resolved_at' => null]);
                }
            }

            return $column->fresh();
        }, 3);

        return new ColumnResource($column);
    }

    public function destroy(Column $column)
    {
        $this->ordering->delete($column);

        return response()->noContent();
    }
}
