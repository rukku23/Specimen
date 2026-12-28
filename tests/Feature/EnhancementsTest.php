<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolved_at_is_set_when_moving_into_is_done_column_and_cleared_on_exit(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $board = $user->boards()->create(['name' => 'Specimen']);
        $todo = $board->columns()->create(['name' => 'Backlog', 'position' => 0, 'is_done' => false]);
        $done = $board->columns()->create(['name' => 'Verified', 'position' => 1, 'is_done' => true]);

        $card = $todo->cards()->create([
            'title' => 'Fix login crash',
            'position' => 0,
            'issue_key' => 'SP-1',
        ]);

        $this->withToken($token)
            ->postJson("/api/cards/{$card->id}/move", [
                'column_id' => $done->id,
                'position' => 0,
            ])
            ->assertOk();

        $this->assertNotNull($card->fresh()->resolved_at);

        $this->withToken($token)
            ->postJson("/api/cards/{$card->id}/move", [
                'column_id' => $todo->id,
                'position' => 0,
            ])
            ->assertOk();

        $this->assertNull($card->fresh()->resolved_at);
    }

    public function test_duplicate_detection_is_owner_scoped_and_returns_similarity(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $token = $owner->createToken('test')->plainTextToken;

        $ownerBoard = $owner->boards()->create(['name' => 'Owner Board']);
        $ownerCol = $ownerBoard->columns()->create(['name' => 'To Do', 'position' => 0]);
        $ownerCol->cards()->create([
            'title' => 'Login page crashes on Safari',
            'description' => 'Submitting the login form on Safari throws a 500 error.',
            'position' => 0,
            'issue_key' => 'SP-10',
        ]);

        $otherBoard = $other->boards()->create(['name' => 'Other Board']);
        $otherCol = $otherBoard->columns()->create(['name' => 'To Do', 'position' => 0]);
        $otherCol->cards()->create([
            'title' => 'Secret Safari login crash',
            'position' => 0,
            'issue_key' => 'OT-1',
        ]);

        $res = $this->withToken($token)
            ->postJson('/api/ai/duplicates', [
                'title' => 'Login page crashes on Safari',
                'description' => '500 error on login form',
            ])
            ->assertOk();

        $matches = $res->json('matches');
        $this->assertCount(1, $matches);
        $this->assertSame('SP-10', $matches[0]['issue_key']);
        $this->assertSame('text similarity', $matches[0]['score_label']);
    }

    public function test_triage_assistant_returns_rule_based_suggestions(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/ai/triage', [
                'title' => 'Production outage crash on checkout',
                'description' => 'Short',
            ])
            ->assertOk()
            ->assertJsonPath('type.value', 'Bug')
            ->assertJsonPath('priority.value', 'Highest');
    }
}
