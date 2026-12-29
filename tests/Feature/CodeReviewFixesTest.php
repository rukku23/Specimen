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
}
