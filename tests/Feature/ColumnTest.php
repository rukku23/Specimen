<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_columns_append_reorder_and_renumber_on_delete()
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $c1 = $this->postJson("/api/boards/{$board->id}/columns", ['name' => 'Todo'])->assertStatus(201)->json('id');
        $c2 = $this->postJson("/api/boards/{$board->id}/columns", ['name' => 'Doing'])->assertStatus(201)->json('id');
        $c3 = $this->postJson("/api/boards/{$board->id}/columns", ['name' => 'Done'])->assertStatus(201)->json('id');

        // Reorder c3 to first (position 0)
        $this->patchJson("/api/columns/{$c3}", ['position' => 0])
            ->assertStatus(200)
            ->assertJsonPath('position', 0);

        $this->assertColumnOrder($board->id, [$c3, $c1, $c2]);

        // Reorder c3 to middle (position 1) and rename
        $this->patchJson("/api/columns/{$c3}", ['name' => 'Review', 'position' => 1])
            ->assertStatus(200)
            ->assertJsonPath('name', 'Review')
            ->assertJsonPath('position', 1);

        $this->assertColumnOrder($board->id, [$c1, $c3, $c2]);

        // Reorder c1 to last (position 2)
        $this->patchJson("/api/columns/{$c1}", ['position' => 2])
            ->assertStatus(200)
            ->assertJsonPath('position', 2);

        $this->assertColumnOrder($board->id, [$c3, $c2, $c1]);

        // Add card to middle column c2 then delete c2
        $card = Card::factory()->create(['column_id' => $c2, 'position' => 0]);
        $this->deleteJson("/api/columns/{$c2}")->assertStatus(204);

        $this->assertDatabaseMissing('columns', ['id' => $c2]);
        $this->assertDatabaseMissing('cards', ['id' => $card->id]);
        $this->assertColumnOrder($board->id, [$c3, $c1]);
    }

    public function test_column_reorder_validation_rejects_invalid_and_out_of_range_positions()
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id]);
        $c1 = Column::factory()->create(['board_id' => $board->id, 'name' => 'A', 'position' => 0]);
        $c2 = Column::factory()->create(['board_id' => $board->id, 'name' => 'B', 'position' => 1]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/columns/{$c1->id}", ['name' => 'Updated', 'position' => 2])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['position']);

        // Failed reorder must roll back name too
        $this->assertDatabaseHas('columns', ['id' => $c1->id, 'name' => 'A', 'position' => 0]);

        $this->patchJson("/api/columns/{$c1->id}", ['position' => -1])->assertStatus(422);
        $this->patchJson("/api/columns/{$c1->id}", ['position' => 1.5])->assertStatus(422);
        $this->patchJson("/api/columns/{$c1->id}", ['position' => 'abc'])->assertStatus(422);
    }

    private function assertColumnOrder(int $boardId, array $expectedIds): void
    {
        $columns = Column::where('board_id', $boardId)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $this->assertSame($expectedIds, $columns->pluck('id')->all());
        $this->assertSame(range(0, count($expectedIds) - 1), $columns->pluck('position')->all());
    }
}
