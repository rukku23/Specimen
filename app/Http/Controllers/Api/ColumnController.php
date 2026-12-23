<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreColumnRequest;
use App\Http\Requests\UpdateColumnRequest;
use App\Http\Resources\ColumnResource;
use App\Models\Board;
use App\Models\Column;
use App\Services\ColumnOrdering;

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

        $column = $this->ordering->update(
            $column,
            $validated['name'] ?? null,
            array_key_exists('position', $validated) ? (int) $validated['position'] : null
        );

        if (array_key_exists('is_done', $validated)) {
            $column->update(['is_done' => (bool) $validated['is_done']]);
        }

        return new ColumnResource($column->fresh());
    }

    public function destroy(Column $column)
    {
        $this->ordering->delete($column);

        return response()->noContent();
    }
}
