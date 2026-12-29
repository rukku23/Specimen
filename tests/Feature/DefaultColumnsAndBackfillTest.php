<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DefaultColumnsAndBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfill_migration_appends_only_missing_defaults_and_is_idempotent(): void
    {
        $user = User::factory()->create();

        // Board 1: no columns
        $emptyBoard = Board::factory()->create(['user_id' => $user->id, 'name' => 'Empty']);

        // Board 2: has custom column with a card + differently cased/spaced "  to do  "
        $partialBoard = Board::factory()->create(['user_id' => $user->id, 'name' => 'Partial']);
        $customCol = Column::factory()->create([
            'board_id' => $partialBoard->id,
            'name' => 'Backlog',
            'position' => 0,
            'is_done' => false,
        ]);
        $card = Card::factory()->create([
            'column_id' => $customCol->id,
            'title' => 'Existing card',
            'position' => 0,
        ]);
        $existingTodo = Column::factory()->create([
            'board_id' => $partialBoard->id,
            'name' => '  to do  ',
            'position' => 1,
            'is_done' => false,
        ]);

        // Board 3: has "DONE " with is_done = false (must not be altered)
        $doneFalseBoard = Board::factory()->create(['user_id' => $user->id, 'name' => 'DoneFalse']);
        $existingDone = Column::factory()->create([
            'board_id' => $doneFalseBoard->id,
            'name' => 'DONE ',
            'position' => 0,
            'is_done' => false,
        ]);

        $migration = require database_path('migrations/2026_12_24_000001_backfill_default_columns_on_existing_boards.php');

        // Run backfill once
        $migration->up();

        // Empty board gets To Do (0), In Progress (1), Done (2, is_done=true)
        $emptyCols = DB::table('columns')->where('board_id', $emptyBoard->id)->orderBy('position')->get();
        $this->assertCount(3, $emptyCols);
        $this->assertSame('To Do', $emptyCols[0]->name);
        $this->assertSame(0, (int) $emptyCols[0]->position);
        $this->assertSame(0, (int) $emptyCols[0]->is_done);
        $this->assertSame('In Progress', $emptyCols[1]->name);
        $this->assertSame(1, (int) $emptyCols[1]->position);
        $this->assertSame(0, (int) $emptyCols[1]->is_done);
        $this->assertSame('Done', $emptyCols[2]->name);
        $this->assertSame(2, (int) $emptyCols[2]->position);
        $this->assertSame(1, (int) $emptyCols[2]->is_done);

        // Partial board keeps existing columns/names/cards untouched, appends In Progress (2) & Done (3)
        $partialCols = DB::table('columns')->where('board_id', $partialBoard->id)->orderBy('position')->get();
        $this->assertCount(4, $partialCols);
        $this->assertSame('Backlog', $partialCols[0]->name);
        $this->assertSame('  to do  ', $partialCols[1]->name);
        $this->assertSame($existingTodo->id, (int) $partialCols[1]->id);
        $this->assertSame('In Progress', $partialCols[2]->name);
        $this->assertSame(2, (int) $partialCols[2]->position);
        $this->assertSame('Done', $partialCols[3]->name);
        $this->assertSame(3, (int) $partialCols[3]->position);
        $this->assertSame(1, (int) $partialCols[3]->is_done);
        $this->assertDatabaseHas('cards', ['id' => $card->id, 'column_id' => $customCol->id, 'position' => 0]);

        // DoneFalse board preserves existing "DONE " with is_done=false and appends To Do & In Progress
        $dfCols = DB::table('columns')->where('board_id', $doneFalseBoard->id)->orderBy('position')->get();
        $this->assertCount(3, $dfCols);
        $this->assertSame($existingDone->id, (int) $dfCols[0]->id);
        $this->assertSame('DONE ', $dfCols[0]->name);
        $this->assertSame(0, (int) $dfCols[0]->is_done);
        $this->assertSame('To Do', $dfCols[1]->name);
        $this->assertSame('In Progress', $dfCols[2]->name);

        // Running backfill a second time adds nothing
        $totalBefore = DB::table('columns')->count();
        $migration->up();
        $this->assertSame($totalBefore, DB::table('columns')->count());
    }

    public function test_moving_card_into_and_out_of_done_updates_completed_and_resolved_timestamps(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $boardId = $this->postJson('/api/boards', ['name' => 'Workflow', 'with_default_columns' => true])->assertCreated()->json('id');
        $board = $this->getJson("/api/boards/{$boardId}")->assertOk();

        $todoId = $board->json('columns.0.id');
        $doneId = $board->json('columns.3.id');

        $cardId = $this->postJson("/api/columns/{$todoId}/cards", ['title' => 'Bug to fix'])
            ->assertCreated()
            ->json('id');

        $this->assertNull(Card::find($cardId)->completed_at);
        $this->assertNull(Card::find($cardId)->resolved_at);

        // Move into Done
        $this->postJson("/api/cards/{$cardId}/move", ['column_id' => $doneId, 'position' => 0])
            ->assertOk();

        $cardInDone = Card::find($cardId);
        $this->assertNotNull($cardInDone->completed_at);
        $this->assertNotNull($cardInDone->resolved_at);

        // Move back out to To Do
        $this->postJson("/api/cards/{$cardId}/move", ['column_id' => $todoId, 'position' => 0])
            ->assertOk();

        $cardBack = Card::find($cardId);
        $this->assertNull($cardBack->completed_at);
        $this->assertNull($cardBack->resolved_at);
    }

    public function test_card_moves_across_standard_statuses_and_from_custom_column_persist_after_reload(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $boardId = $this->postJson('/api/boards', ['name' => 'Status Flow', 'with_default_columns' => true])->assertCreated()->json('id');
        $customColId = $this->postJson("/api/boards/{$boardId}/columns", ['name' => 'Backlog'])
            ->assertCreated()
            ->json('id');

        $boardRes = $this->getJson("/api/boards/{$boardId}")->assertOk();
        $todoId = $boardRes->json('columns.0.id');
        $inProgressId = $boardRes->json('columns.1.id');
        $doneId = $boardRes->json('columns.3.id');

        $cardId = $this->postJson("/api/columns/{$customColId}/cards", ['title' => 'Triage me'])
            ->assertCreated()
            ->json('id');

        // Move custom -> In Progress
        $this->postJson("/api/cards/{$cardId}/move", ['column_id' => $inProgressId, 'position' => 0])
            ->assertOk()
            ->assertJsonPath('status', 'In Progress');

        // Reload and verify custom column still exists and card persisted in In Progress
        $reloaded = $this->getJson("/api/boards/{$boardId}")->assertOk();
        $this->assertCount(5, $reloaded->json('columns'));
        $this->assertSame('Backlog', $reloaded->json('columns.4.name'));
        $this->assertSame($cardId, $reloaded->json('columns.1.cards.0.id'));
        $this->assertSame('In Progress', $reloaded->json('columns.1.cards.0.status'));

        // Move In Progress -> Done
        $this->postJson("/api/cards/{$cardId}/move", ['column_id' => $doneId, 'position' => 0])
            ->assertOk()
            ->assertJsonPath('status', 'Done');

        $this->assertNotNull(Card::find($cardId)->completed_at);
        $this->assertNotNull(Card::find($cardId)->resolved_at);

        // Activity log recorded the moves
        $activity = $this->getJson("/api/boards/{$boardId}/activity?card_id={$cardId}")
            ->assertOk()
            ->json();

        $actions = array_column($activity, 'action');
        $this->assertContains('moved', $actions);

        // Move Done -> To Do clears completion
        $this->postJson("/api/cards/{$cardId}/move", ['column_id' => $todoId, 'position' => 0])
            ->assertOk()
            ->assertJsonPath('status', 'To Do');

        $this->assertNull(Card::find($cardId)->completed_at);
        $this->assertNull(Card::find($cardId)->resolved_at);
    }
}
