<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_list_show_rename_and_delete_boards()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $first = $this->postJson('/api/boards', ['name' => 'First', 'with_default_columns' => false])->assertStatus(201);
        $second = $this->postJson('/api/boards', ['name' => 'Second', 'with_default_columns' => false])->assertStatus(201);

        $this->getJson('/api/boards')
            ->assertStatus(200)
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $second->json('id'))
            ->assertJsonPath('1.id', $first->json('id'));

        $this->patchJson('/api/boards/'.$first->json('id'), ['name' => 'Renamed'])
            ->assertStatus(200)
            ->assertJsonPath('name', 'Renamed');

        $board = Board::find($first->json('id'));
        $colB = Column::factory()->create(['board_id' => $board->id, 'name' => 'Done', 'position' => 1]);
        $colA = Column::factory()->create(['board_id' => $board->id, 'name' => 'Todo', 'position' => 0]);
        $card2 = Card::factory()->create(['column_id' => $colA->id, 'title' => 'Second card', 'position' => 1]);
        $card1 = Card::factory()->create(['column_id' => $colA->id, 'title' => 'First card', 'position' => 0]);

        $this->getJson("/api/boards/{$board->id}")
            ->assertStatus(200)
            ->assertJsonPath('name', 'Renamed')
            ->assertJsonPath('columns.0.id', $colA->id)
            ->assertJsonPath('columns.1.id', $colB->id)
            ->assertJsonPath('columns.0.cards.0.id', $card1->id)
            ->assertJsonPath('columns.0.cards.1.id', $card2->id);

        $this->deleteJson("/api/boards/{$board->id}")->assertStatus(204);

        $this->assertDatabaseMissing('boards', ['id' => $board->id]);
        $this->assertDatabaseMissing('columns', ['id' => $colA->id]);
        $this->assertDatabaseMissing('cards', ['id' => $card1->id]);
    }

    public function test_board_validation_and_non_numeric_ids()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/boards', ['name' => '   '])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->postJson('/api/boards', ['name' => str_repeat('a', 101)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->getJson('/api/boards/abc')->assertStatus(404);
        $this->getJson('/api/boards/99999')->assertStatus(404);
    }

    public function test_with_default_columns_creates_three_columns_and_omitting_creates_empty_board(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Omitted -> creates 3 default columns
        $omittedId = $this->postJson('/api/boards', ['name' => 'Omitted Default Board'])
            ->assertCreated()
            ->json('id');

        $this->getJson("/api/boards/{$omittedId}")
            ->assertOk()
            ->assertJsonCount(4, 'columns')
            ->assertJsonPath('columns.0.name', 'To Do')
            ->assertJsonPath('columns.0.status_key', 'todo')
            ->assertJsonPath('columns.0.is_done', false)
            ->assertJsonPath('columns.1.name', 'In Progress')
            ->assertJsonPath('columns.1.status_key', 'in_progress')
            ->assertJsonPath('columns.1.is_done', false)
            ->assertJsonPath('columns.2.name', 'In Review')
            ->assertJsonPath('columns.2.status_key', 'in_review')
            ->assertJsonPath('columns.2.is_done', false)
            ->assertJsonPath('columns.3.name', 'Done')
            ->assertJsonPath('columns.3.status_key', 'done')
            ->assertJsonPath('columns.3.is_done', true);

        // Explicit false -> creates empty board
        $emptyId = $this->postJson('/api/boards', [
            'name' => 'Empty Board',
            'with_default_columns' => false,
        ])
            ->assertCreated()
            ->json('id');

        $this->getJson("/api/boards/{$emptyId}")
            ->assertOk()
            ->assertJsonCount(0, 'columns');

        // Explicit true -> creates 4 default columns
        $defaultId = $this->postJson('/api/boards', [
            'name' => 'Default Board',
            'with_default_columns' => true,
        ])
            ->assertCreated()
            ->json('id');

        $this->getJson("/api/boards/{$defaultId}")
            ->assertOk()
            ->assertJsonCount(4, 'columns');

        // Invalid non-boolean -> 422
        $this->postJson('/api/boards', [
            'name' => 'Invalid Board',
            'with_default_columns' => 'not-a-bool',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['with_default_columns']);
    }
}
