<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBoardRequest;
use App\Http\Requests\UpdateBoardRequest;
use App\Http\Resources\BoardResource;
use App\Models\Board;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BoardController extends Controller
{
    public function index(Request $request)
    {
        $boards = $request->user()->boards()->get();

        return BoardResource::collection($boards);
    }

    public function store(StoreBoardRequest $request)
    {
        $validated = $request->validated();
        $withDefaults = array_key_exists('with_default_columns', $validated)
            ? (bool) $validated['with_default_columns']
            : true;

        $board = DB::transaction(function () use ($request, $validated, $withDefaults) {
            $board = $request->user()->boards()->create([
                'name' => $validated['name'],
                'key_prefix' => Board::generatePrefix($validated['name']),
                'next_item_number' => 1,
                'is_starred' => false,
            ]);

            if ($withDefaults) {
                $board->columns()->create(['name' => 'To Do', 'position' => 0, 'is_done' => false, 'status_key' => 'todo']);
                $board->columns()->create(['name' => 'In Progress', 'position' => 1, 'is_done' => false, 'status_key' => 'in_progress']);
                $board->columns()->create(['name' => 'In Review', 'position' => 2, 'is_done' => false, 'status_key' => 'in_review']);
                $board->columns()->create(['name' => 'Done', 'position' => 3, 'is_done' => true, 'status_key' => 'done']);
            }

            return $board;
        });

        return (new BoardResource($board))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Board $board)
    {
        $board->load('columns.cards');

        return new BoardResource($board);
    }

    public function update(UpdateBoardRequest $request, Board $board)
    {
        $board->update($request->validated());

        return new BoardResource($board);
    }

    public function destroy(Board $board)
    {
        $board->delete();

        return response()->noContent();
    }
}
