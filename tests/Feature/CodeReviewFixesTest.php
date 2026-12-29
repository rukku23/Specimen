<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CodeReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_patch_card_ignores_arbitrary_status_and_resolution_does_not_mark_complete(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $boardId = $this->postJson('/api/boards', ['name' => 'Review Board', 'with_default_columns' => true])
            ->assertCreated()
            ->json('id');
        $board = $this->getJson("/api/boards/{$boardId}")->assertOk();
        $todoId = $board->json('columns.0.id');

        $cardId = $this->postJson("/api/columns/{$todoId}/cards", [
            'title' => 'Check status',
            'status' => 'banana',
        ])
            ->assertCreated()
            ->assertJsonPath('status', 'To Do')
            ->json('id');

        $this->patchJson("/api/cards/{$cardId}", [
            'status' => 'banana',
            'resolution' => 'done',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'To Do')
            ->assertJsonPath('completed_at', null);
    }

    public function test_ask_ai_ignores_saved_custom_endpoint_and_validates_github_repository(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Invalid GitHub repo format -> 422
        $this->putJson('/api/integrations/github', [
            'config' => ['repository' => 'not a valid repo!'],
        ])->assertStatus(422);

        // Valid GitHub repo format -> 200
        $this->putJson('/api/integrations/github', [
            'config' => ['repository' => 'rukku23/specimen'],
        ])->assertOk();

        // Even if a malicious/legacy custom endpoint exists in DB, askAi only posts to OpenAI
        $integration = new Integration([
            'provider' => 'ai_provider',
            'status' => 'configured',
            'config_json' => ['endpoint' => 'http://169.254.169.254/latest/meta-data', 'model' => 'gpt-4o-mini'],
            'encrypted_token' => Crypt::encryptString('sk-test-token'),
        ]);
        $integration->user_id = $user->id;
        $integration->save();

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Safe answer']]],
            ], 200),
        ]);

        $this->postJson('/api/ai/ask', ['prompt' => 'Summarize'])
            ->assertOk()
            ->assertJsonPath('reply', 'Safe answer');

        Http::assertSent(fn ($request) => $request->url() === 'https://api.openai.com/v1/chat/completions');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '169.254.169.254'));
    }

    public function test_toggling_column_is_done_updates_existing_cards_in_transaction(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $boardId = $this->postJson('/api/boards', ['name' => 'Done Sync', 'with_default_columns' => false])
            ->assertCreated()
            ->json('id');
        $colId = $this->postJson("/api/boards/{$boardId}/columns", ['name' => 'Staging'])
            ->assertCreated()
            ->json('id');
        $cardId = $this->postJson("/api/columns/{$colId}/cards", ['title' => 'Existing card'])
            ->assertCreated()
            ->json('id');

        $this->patchJson("/api/columns/{$colId}", ['is_done' => true])
            ->assertOk()
            ->assertJsonPath('is_done', true);

        $card = \App\Models\Card::find($cardId);
        $this->assertNotNull($card->completed_at);
        $this->assertNotNull($card->resolved_at);

        $this->patchJson("/api/columns/{$colId}", ['is_done' => false])
            ->assertOk()
            ->assertJsonPath('is_done', false);

        $card->refresh();
        $this->assertNull($card->completed_at);
        $this->assertNull($card->resolved_at);
    }

    public function test_parent_cycle_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $boardId = $this->postJson('/api/boards', ['name' => 'Cycle Board', 'with_default_columns' => true])
            ->assertCreated()
            ->json('id');
        $colId = $this->getJson("/api/boards/{$boardId}")->json('columns.0.id');

        $cardA = $this->postJson("/api/columns/{$colId}/cards", ['title' => 'Card A'])->assertCreated()->json('id');
        $cardB = $this->postJson("/api/columns/{$colId}/cards", ['title' => 'Card B', 'parent_id' => $cardA])->assertCreated()->json('id');

        // A -> B -> A must fail with 422
        $this->patchJson("/api/cards/{$cardA}", ['parent_id' => $cardB])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);
    }

    public function test_lead_time_and_cycle_time_are_computed_separately(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $boardId = $this->postJson('/api/boards', ['name' => 'Metrics Board', 'with_default_columns' => true])
            ->assertCreated()
            ->json('id');
        $board = $this->getJson("/api/boards/{$boardId}")->assertOk();
        $todoId = $board->json('columns.0.id');
        $doneId = $board->json('columns.3.id');

        // Card created directly in Done has lead time, but NO move out of first column -> cycle_time_hours is null
        $directDoneCardId = $this->postJson("/api/columns/{$doneId}/cards", ['title' => 'Direct done'])
            ->assertCreated()
            ->json('id');
        \App\Models\Card::whereKey($directDoneCardId)->update([
            'created_at' => now()->subHours(10),
        ]);

        $reports1 = $this->getJson("/api/boards/{$boardId}/reports?days=14")->assertOk();
        $this->assertGreaterThan(0, $reports1->json('lead_time_hours'));
        $this->assertNull($reports1->json('cycle_time_hours'));

        // Card created in first column, moved out 2 hours before completion -> cycle_time_hours differs from lead_time_hours
        $flowCardId = $this->postJson("/api/columns/{$todoId}/cards", ['title' => 'Flow card'])
            ->assertCreated()
            ->json('id');
        \App\Models\Card::whereKey($flowCardId)->update([
            'created_at' => now()->subHours(20),
        ]);
        $this->postJson("/api/cards/{$flowCardId}/move", ['column_id' => $doneId, 'position' => 1])->assertOk();
        \Illuminate\Support\Facades\DB::table('activity_logs')
            ->where('card_id', $flowCardId)
            ->where('action', 'moved')
            ->update(['created_at' => now()->subHours(2)]);

        $reports2 = $this->getJson("/api/boards/{$boardId}/reports?days=14")->assertOk();
        $this->assertEqualsWithDelta(2.0, $reports2->json('cycle_time_hours'), 0.2);
        $this->assertGreaterThan(10.0, $reports2->json('lead_time_hours'));
    }
}
