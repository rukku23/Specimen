<?php

namespace App\Services;

use App\Models\Board;
use App\Models\Column;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ColumnOrdering
{
    public function create(Board $board, string $name): Column
    {
        return DB::transaction(function () use ($board, $name) {
            Board::whereKey($board->id)->lockForUpdate()->first();

            $position = Column::where('board_id', $board->id)->count();

            $column = new Column([
                'name' => $name,
                'position' => $position,
            ]);
            $column->board_id = $board->id;
            $column->save();

            return $column;
        }, 3);
    }

    public function update(Column $column, ?string $name, ?int $position): Column
    {
        return DB::transaction(function () use ($column, $name, $position) {
            Board::whereKey($column->board_id)->lockForUpdate()->first();

            $column = Column::findOrFail($column->id);

            if ($name !== null) {
                $column->name = $name;
            }

            if ($position !== null) {
                $ids = Column::where('board_id', $column->board_id)
                    ->where('id', '!=', $column->id)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->pluck('id')
                    ->all();

                if ($position > count($ids)) {
                    throw ValidationException::withMessages([
                        'position' => ['The position may not be greater than '.count($ids).'.'],
                    ]);
                }

                array_splice($ids, $position, 0, [$column->id]);

                $column->position = $position;
                $column->save();

                $this->renumber($ids);
            } elseif ($name !== null) {
                $column->save();
            }

            return $column->fresh();
        }, 3);
    }

    public function delete(Column $column): void
    {
        DB::transaction(function () use ($column) {
            Board::whereKey($column->board_id)->lockForUpdate()->first();

            $column = Column::findOrFail($column->id);
            $boardId = $column->board_id;
            $column->delete();

            $ids = Column::where('board_id', $boardId)
                ->orderBy('position')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $this->renumber($ids);
        }, 3);
    }

    private function renumber(array $ids): void
    {
        foreach ($ids as $index => $id) {
            Column::whereKey($id)->update(['position' => $index]);
        }
    }
}
