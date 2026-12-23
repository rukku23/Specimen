<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SavedFilter;
use Illuminate\Http\Request;

class SavedFilterController extends Controller
{
    public function index(Request $request)
    {
        $query = SavedFilter::where('user_id', $request->user()->id)
            ->orderByDesc('created_at');

        if ($request->filled('board_id')) {
            $query->where('board_id', (int) $request->query('board_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80'],
            'board_id' => ['nullable', 'integer', 'min:1'],
            'query_json' => ['required', 'array'],
        ]);

        if (! empty($validated['board_id'])) {
            $ownsBoard = $request->user()->boards()->whereKey($validated['board_id'])->exists();
            if (! $ownsBoard) {
                abort(404);
            }
        }

        $filter = new SavedFilter([
            'board_id' => $validated['board_id'] ?? null,
            'name' => trim($validated['name']),
            'query_json' => $validated['query_json'],
        ]);
        $filter->user_id = $request->user()->id;
        $filter->save();

        return response()->json($filter, 201);
    }

    public function destroy(Request $request, SavedFilter $savedFilter)
    {
        if ($savedFilter->user_id !== $request->user()->id) {
            abort(404);
        }

        $savedFilter->delete();

        return response()->noContent();
    }
}
