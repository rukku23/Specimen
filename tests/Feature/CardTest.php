<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CardTest extends TestCase
{
    use RefreshDatabase;

    public function test_cards_can_be_created_edited_and_deleted_with_dense_positions()
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id]);
        $column = Column::factory()->create(['board_id' => $board->id, 'position' => 0]);
        Sanctum::actingAs($user);

        $c1 = $this->postJson("/api/columns/{$column->id}/cards", [
            'title' => 'Bug 1',
        ])->assertStatus(201)->assertJsonPath('description', null)->assertJsonPath('position', 0)->json('id');

        $c2 = $this->postJson("/api/columns/{$column->id}/cards", [
            'title' => 'Bug 2',
            'description' => 'Details',
        ])->assertStatus(201)->assertJsonPath('position', 1)->json('id');

        $c3 = $this->postJson("/api/columns/{$column->id}/cards", [
            'title' => 'Bug 3',
        ])->assertStatus(201)->assertJsonPath('position', 2)->json('id');

        // Edit title only, then clear description, then empty PATCH no-op
        $this->patchJson("/api/cards/{$c2}", ['title' => 'Bug 2 updated'])
            ->assertStatus(200)
            ->assertJsonPath('title', 'Bug 2 updated')
            ->assertJsonPath('description', 'Details');

        $this->patchJson("/api/cards/{$c2}", ['description' => null])
            ->assertStatus(200)
            ->assertJsonPath('description', null);

        $this->patchJson("/api/cards/{$c2}", [])
            ->assertStatus(200)
            ->assertJsonPath('title', 'Bug 2 updated');

        // Delete middle card and check remaining positions are 0, 1
        $this->deleteJson("/api/cards/{$c2}")->assertStatus(204);

        $remaining = Card::where('column_id', $column->id)->orderBy('position')->get();
        $this->assertSame([$c1, $c3], $remaining->pluck('id')->all());
        $this->assertSame([0, 1], $remaining->pluck('position')->all());
    }

    public function test_card_validation_rejects_blank_or_oversized_fields()
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id]);
        $column = Column::factory()->create(['board_id' => $board->id, 'position' => 0]);
        $card = Card::factory()->create(['column_id' => $column->id, 'position' => 0]);
        Sanctum::actingAs($user);

        $this->postJson("/api/columns/{$column->id}/cards", ['title' => '   '])->assertStatus(422);
        $this->patchJson("/api/cards/{$card->id}", ['title' => ''])->assertStatus(422);
        $this->patchJson("/api/cards/{$card->id}", ['title' => str_repeat('x', 201)])->assertStatus(422);
        $this->patchJson("/api/cards/{$card->id}", ['description' => str_repeat('x', 5001)])->assertStatus(422);
    }
}
