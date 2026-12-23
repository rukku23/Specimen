<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CardMoveTest extends TestCase
{
    use RefreshDatabase;

    public function test_move_card_within_same_column()
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id]);
        $col = Column::factory()->create(['board_id' => $board->id, 'position' => 0]);
        $a = Card::factory()->create(['column_id' => $col->id, 'position' => 0]);
        $b = Card::factory()->create(['column_id' => $col->id, 'position' => 1]);
        $c = Card::factory()->create(['column_id' => $col->id, 'position' => 2]);

        Sanctum::actingAs($user);

        // Move A down to end (2): [B, C, A]
        $this->postJson("/api/cards/{$a->id}/move", ['column_id' => $col->id, 'position' => 2])
            ->assertStatus(200)
            ->assertJsonPath('position', 2);
        $this->assertCardOrder($col->id, [$b->id, $c->id, $a->id]);

        // Move A up to middle (1): [B, A, C]
        $this->postJson("/api/cards/{$a->id}/move", ['column_id' => $col->id, 'position' => 1])
            ->assertStatus(200);
        $this->assertCardOrder($col->id, [$b->id, $a->id, $c->id]);

        // Move C to first (0): [C, B, A]
        $this->postJson("/api/cards/{$c->id}/move", ['column_id' => $col->id, 'position' => 0])
            ->assertStatus(200);
        $this->assertCardOrder($col->id, [$c->id, $b->id, $a->id]);

        // No-op move to same position
        $this->postJson("/api/cards/{$b->id}/move", ['column_id' => $col->id, 'position' => 1])
            ->assertStatus(200);
        $this->assertCardOrder($col->id, [$c->id, $b->id, $a->id]);
    }

    public function test_move_card_across_columns_and_verify_board_show_order()
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id]);
        $todo = Column::factory()->create(['board_id' => $board->id, 'position' => 0]);
        $doing = Column::factory()->create(['board_id' => $board->id, 'position' => 1]);
        $done = Column::factory()->create(['board_id' => $board->id, 'position' => 2]);

        $t1 = Card::factory()->create(['column_id' => $todo->id, 'position' => 0]);
        $t2 = Card::factory()->create(['column_id' => $todo->id, 'position' => 1]);
        $d1 = Card::factory()->create(['column_id' => $doing->id, 'position' => 0]);
        $d2 = Card::factory()->create(['column_id' => $doing->id, 'position' => 1]);

        Sanctum::actingAs($user);

        // Move t1 into middle of doing (position 1)
        $this->postJson("/api/cards/{$t1->id}/move", ['column_id' => $doing->id, 'position' => 1])
            ->assertStatus(200)
            ->assertJsonPath('column_id', $doing->id)
            ->assertJsonPath('position', 1);

        $this->assertCardOrder($todo->id, [$t2->id]);
        $this->assertCardOrder($doing->id, [$d1->id, $t1->id, $d2->id]);

        // Move t2 into empty done column (position 0)
        $this->postJson("/api/cards/{$t2->id}/move", ['column_id' => $done->id, 'position' => 0])
            ->assertStatus(200);

        $this->assertCardOrder($todo->id, []);
        $this->assertCardOrder($done->id, [$t2->id]);

        // Verify GET /api/boards/{id} returns exact stored order
        $this->getJson("/api/boards/{$board->id}")
            ->assertStatus(200)
            ->assertJsonPath('columns.0.cards', [])
            ->assertJsonPath('columns.1.cards.0.id', $d1->id)
            ->assertJsonPath('columns.1.cards.1.id', $t1->id)
            ->assertJsonPath('columns.1.cards.2.id', $d2->id)
            ->assertJsonPath('columns.2.cards.0.id', $t2->id);
    }

    public function test_move_rejects_invalid_positions_and_cross_board_moves_without_changing_db()
    {
        $user = User::factory()->create();
        $board1 = Board::factory()->create(['user_id' => $user->id]);
        $board2 = Board::factory()->create(['user_id' => $user->id]);
        $col1 = Column::factory()->create(['board_id' => $board1->id, 'position' => 0]);
        $col2 = Column::factory()->create(['board_id' => $board2->id, 'position' => 0]);
        $card = Card::factory()->create(['column_id' => $col1->id, 'position' => 0]);

        Sanctum::actingAs($user);

        $this->postJson("/api/cards/{$card->id}/move", ['column_id' => $col1->id, 'position' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['position']);

        $this->postJson("/api/cards/{$card->id}/move", ['column_id' => $col1->id, 'position' => -1])
            ->assertStatus(422);

        $this->postJson("/api/cards/{$card->id}/move", ['column_id' => $col1->id, 'position' => 0.5])
            ->assertStatus(422);

        $this->postJson("/api/cards/{$card->id}/move", ['column_id' => $col2->id, 'position' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['column_id']);

        $this->postJson("/api/cards/{$card->id}/move", ['column_id' => 99999, 'position' => 0])
            ->assertStatus(404);

        $this->assertCardOrder($col1->id, [$card->id]);
    }

    private function assertCardOrder(int $columnId, array $expectedIds): void
    {
        $cards = Card::where('column_id', $columnId)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $this->assertSame($expectedIds, $cards->pluck('id')->all());
        $expectedPositions = $expectedIds === [] ? [] : range(0, count($expectedIds) - 1);
        $this->assertSame($expectedPositions, $cards->pluck('position')->all());
    }
}
