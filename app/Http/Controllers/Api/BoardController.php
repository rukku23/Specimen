<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBoardRequest;
use App\Http\Requests\UpdateBoardRequest;
use App\Http\Resources\BoardResource;
use App\Models\Board;
use Illuminate\Http\Request;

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
        $board = $request->user()->boards()->create([
            'name' => $validated['name'],
            'key_prefix' => Board::generatePrefix($validated['name']),
            'next_item_number' => 1,
            'is_starred' => false,
        ]);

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
