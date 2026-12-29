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

class StatusColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_key_backfill_handles_matching_duplicates_missing_and_is_idempotent(): void
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id, 'name' => 'Fan page']);

        $custom = Column::factory()->create(['board_id' => $board->id, 'name' => 'sr.noooo', 'position' => 0, 'is_done' => false, 'status_key' => null]);
        $card = Card::factory()->create(['column_id' => $custom->id, 'title' => 'Keep me here', 'position' => 0]);

        $firstTodo = Column::factory()->create(['board_id' => $board->id, 'name' => '  to do  ', 'position' => 1, 'is_done' => false, 'status_key' => null]);
        $dupTodo = Column::factory()->create(['board_id' => $board->id, 'name' => 'TO DO', 'position' => 2, 'is_done' => false, 'status_key' => null]);

        $migration = require database_path('migrations/2026_12_24_000002_add_status_key_to_columns_and_backfill.php');
        $migration->up();

        // First matching "to do" gets status_key='todo'; duplicate stays null
        $this->assertSame('todo', $firstTodo->fresh()->status_key);
        $this->assertNull($dupTodo->fresh()->status_key);
        $this->assertNull($custom->fresh()->status_key);

        // Missing in_progress, in_review, done created after position 2
        $cols = DB::table('columns')->where('board_id', $board->id)->orderBy('position')->get();
        $this->assertCount(6, $cols);
        $this->assertSame(['todo', 'in_progress', 'in_review', 'done'], array_values(array_filter($cols->pluck('status_key')->all())));

        // Card untouched in custom column
        $this->assertDatabaseHas('cards', ['id' => $card->id, 'column_id' => $custom->id, 'position' => 0]);

        // Second run adds nothing
        $migration->up();
        $this->assertSame(6, DB::table('columns')->where('board_id', $board->id)->count());
    }

    public function test_set_status_endpoint_handles_all_statuses_unchanged_invalid_deleted_column_and_ownership(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($owner);

        $boardId = $this->postJson('/api/boards', ['name' => 'Status Board', 'with_default_columns' => true])->assertCreated()->json('id');
        $customColId = $this->postJson("/api/boards/{$boardId}/columns", ['name' => 'Custom'])->assertCreated()->json('id');

        $cardId = $this->postJson("/api/columns/{$customColId}/cards", ['title' => 'Triage item'])
            ->assertCreated()
            ->json('id');

        // Invalid status -> 422
        $this->postJson("/api/cards/{$cardId}/status", ['status_key' => 'bogus'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status_key']);

        // Move through all four statuses
        foreach (['todo', 'in_progress', 'in_review', 'done'] as $statusKey) {
            $this->postJson("/api/cards/{$cardId}/status", ['status_key' => $statusKey])
                ->assertOk()
                ->assertJsonPath('status_key', $statusKey);
        }

        // Done sets completion and resolution dates
        $doneCard = Card::find($cardId);
        $this->assertNotNull($doneCard->completed_at);
        $this->assertNotNull($doneCard->resolved_at);

        // Unchanged status does not add history
        $activityCountBefore = DB::table('activity_logs')->where('card_id', $cardId)->count();
        $this->postJson("/api/cards/{$cardId}/status", ['status_key' => 'done'])->assertOk();
        $this->assertSame($activityCountBefore, DB::table('activity_logs')->where('card_id', $cardId)->count());

        // Leaving done clears completion and resolution dates
        $this->postJson("/api/cards/{$cardId}/status", ['status_key' => 'in_review'])->assertOk();
        $reviewCard = Card::find($cardId);
        $this->assertNull($reviewCard->completed_at);
        $this->assertNull($reviewCard->resolved_at);

        // Delete In Review column, then move another card to in_review -> recreates it on demand
        $inReviewColId = Column::where('board_id', $boardId)->where('status_key', 'in_review')->value('id');
        $this->deleteJson("/api/columns/{$inReviewColId}")->assertNoContent();
        $this->assertNull(Column::where('board_id', $boardId)->where('status_key', 'in_review')->first());

        $newCardId = $this->postJson("/api/columns/{$customColId}/cards", ['title' => 'Recreate test'])->assertCreated()->json('id');
        $this->postJson("/api/cards/{$newCardId}/status", ['status_key' => 'in_review'])
            ->assertOk()
            ->assertJsonPath('status_key', 'in_review');

        // Ownership check: another user gets 404
        Sanctum::actingAs($other);
        $this->postJson("/api/cards/{$newCardId}/status", ['status_key' => 'done'])->assertStatus(404);
    }
}
