<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CardResource;
use App\Models\Board;
use App\Models\BoardForm;
use App\Models\Card;
use App\Models\Column;
use App\Services\CardOrdering;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BoardFormController extends Controller
{
    public function __construct(private CardOrdering $ordering)
    {
    }

    public function index(Board $board)
    {
        return response()->json(
            BoardForm::where('board_id', $board->id)->orderByDesc('updated_at')->get()
        );
    }

    public function store(Request $request, Board $board)
    {
        $validated = $request->validate([
            'template' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'min:1', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'target_column_id' => ['nullable', 'integer', 'min:1'],
            'fields_json' => ['required', 'array', 'min:1'],
        ]);

        if (! empty($validated['target_column_id'])) {
            $colExists = Column::where('board_id', $board->id)
                ->whereKey($validated['target_column_id'])
                ->exists();
            if (! $colExists) {
                abort(404);
            }
        }

        $form = BoardForm::create([
            'board_id' => $board->id,
            'template' => $validated['template'],
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? null,
            'target_column_id' => $validated['target_column_id'] ?? null,
            'fields_json' => $validated['fields_json'],
        ]);

        return response()->json($form, 201);
    }

    public function submit(Request $request, Board $board)
    {
        $validated = $request->validate([
            'column_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'min:1', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['sometimes', 'string', Rule::in(Card::TYPES)],
            'priority' => ['sometimes', 'string', Rule::in(Card::PRIORITIES)],
            'assignee_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);

        $column = Column::where('board_id', $board->id)
            ->whereKey($validated['column_id'])
            ->firstOrFail();

        $card = $this->ordering->create($column, $validated, $request->user());

        return (new CardResource($card))
            ->response()
            ->setStatusCode(201);
    }
}
