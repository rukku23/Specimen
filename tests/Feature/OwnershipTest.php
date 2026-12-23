<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_list_only_returns_authenticated_users_boards()
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $aliceBoard = Board::factory()->create(['user_id' => $alice->id, 'name' => 'Alice Board']);
        Board::factory()->create(['user_id' => $bob->id, 'name' => 'Bob Board']);

        Sanctum::actingAs($alice);

        $response = $this->getJson('/api/boards');

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $aliceBoard->id)
            ->assertJsonPath('0.name', 'Alice Board');
    }

    public function test_user_cannot_access_or_modify_another_users_resources()
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $bobBoard = Board::factory()->create(['user_id' => $bob->id, 'name' => 'Secret']);
        $bobColumn = Column::factory()->create(['board_id' => $bobBoard->id, 'name' => 'Todo', 'position' => 0]);
        $bobCard = Card::factory()->create(['column_id' => $bobColumn->id, 'title' => 'Bug', 'position' => 0]);

        $aliceBoard = Board::factory()->create(['user_id' => $alice->id]);
        $aliceColumn = Column::factory()->create(['board_id' => $aliceBoard->id, 'position' => 0]);
        $aliceCard = Card::factory()->create(['column_id' => $aliceColumn->id, 'position' => 0]);

        Sanctum::actingAs($alice);

        // Boards
        $this->getJson("/api/boards/{$bobBoard->id}")->assertStatus(404);
        $this->patchJson("/api/boards/{$bobBoard->id}", ['name' => 'Hacked'])->assertStatus(404);
        $this->deleteJson("/api/boards/{$bobBoard->id}")->assertStatus(404);

        // Columns
        $this->postJson("/api/boards/{$bobBoard->id}/columns", ['name' => 'Injected'])->assertStatus(404);
        $this->patchJson("/api/columns/{$bobColumn->id}", ['name' => 'Hacked'])->assertStatus(404);
        $this->deleteJson("/api/columns/{$bobColumn->id}")->assertStatus(404);

        // Cards
        $this->postJson("/api/columns/{$bobColumn->id}/cards", ['title' => 'Injected'])->assertStatus(404);
        $this->patchJson("/api/cards/{$bobCard->id}", ['title' => 'Hacked'])->assertStatus(404);
        $this->deleteJson("/api/cards/{$bobCard->id}")->assertStatus(404);
        $this->postJson("/api/cards/{$bobCard->id}/move", [
            'column_id' => $aliceColumn->id,
            'position' => 0,
        ])->assertStatus(404);

        // Moving own card into another user's column
        $this->postJson("/api/cards/{$aliceCard->id}/move", [
            'column_id' => $bobColumn->id,
            'position' => 0,
        ])->assertStatus(404);

        $this->assertDatabaseHas('boards', ['id' => $bobBoard->id, 'name' => 'Secret']);
        $this->assertDatabaseHas('columns', ['id' => $bobColumn->id, 'name' => 'Todo']);
        $this->assertDatabaseHas('cards', ['id' => $bobCard->id, 'title' => 'Bug']);
        $this->assertDatabaseHas('cards', ['id' => $aliceCard->id, 'column_id' => $aliceColumn->id]);
    }

    public function test_missing_and_foreign_resources_return_identical_404_bodies_even_with_invalid_input()
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobBoard = Board::factory()->create(['user_id' => $bob->id]);

        Sanctum::actingAs($alice);

        $missing = $this->getJson('/api/boards/999999');
        $foreign = $this->getJson("/api/boards/{$bobBoard->id}");
        $foreignInvalid = $this->patchJson("/api/boards/{$bobBoard->id}", ['name' => '']);

        $missing->assertStatus(404);
        $foreign->assertStatus(404);
        $foreignInvalid->assertStatus(404);

        $this->assertSame($missing->json(), $foreign->json());
        $this->assertSame($missing->json(), $foreignInvalid->json());
    }

    public function test_user_id_in_request_body_is_ignored_when_creating_board()
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        Sanctum::actingAs($alice);

        $response = $this->postJson('/api/boards', [
            'name' => 'My Board',
            'user_id' => $bob->id,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('boards', [
            'id' => $response->json('id'),
            'user_id' => $alice->id,
        ]);
    }
}
