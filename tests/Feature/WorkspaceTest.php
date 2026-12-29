<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_item_creation_assigns_key_logs_activity_and_creates_notification()
    {
        $user = User::factory()->create(['name' => 'Ada']);
        $board = Board::factory()->create([
            'user_id' => $user->id,
            'name' => 'Fan page',
            'key_prefix' => 'FP',
            'next_item_number' => 1,
        ]);
        $col = Column::factory()->create(['board_id' => $board->id, 'name' => 'To do', 'position' => 0]);

        Sanctum::actingAs($user);

        $epicRes = $this->postJson("/api/columns/{$col->id}/cards", [
            'title' => 'Checkout Redesign',
            'type' => 'Epic',
            'priority' => 'High',
        ])->assertStatus(201);

        $epicId = $epicRes->json('id');
        $this->assertSame('FP-1', $epicRes->json('key'));

        $bugRes = $this->postJson("/api/columns/{$col->id}/cards", [
            'title' => 'Button clipped on mobile',
            'type' => 'Bug',
            'priority' => 'Highest',
            'assignee_name' => 'Grace',
            'parent_id' => $epicId,
            'due_date' => now()->addDays(2)->format('Y-m-d'),
        ])->assertStatus(201);

        $this->assertSame('FP-2', $bugRes->json('key'));
        $this->assertSame('Bug', $bugRes->json('type'));
        $this->assertSame('Highest', $bugRes->json('priority'));
        $this->assertSame('Grace', $bugRes->json('assignee_name'));
        $this->assertSame($epicId, $bugRes->json('parent_id'));

        $activity = $this->getJson("/api/boards/{$board->id}/activity")
            ->assertStatus(200)
            ->json();
        $this->assertCount(2, $activity);

        $notifs = $this->getJson('/api/notifications')->assertStatus(200);
        $this->assertSame(2, $notifs->json('unread_count'));

        $this->postJson('/api/notifications/read')->assertStatus(200)
            ->assertJsonPath('unread_count', 0);
    }

    public function test_global_search_and_star_are_scoped_to_owner()
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $aliceBoard = Board::factory()->create(['user_id' => $alice->id, 'name' => 'Fan page', 'key_prefix' => 'FP']);
        $aliceCol = Column::factory()->create(['board_id' => $aliceBoard->id, 'name' => 'To do', 'position' => 0]);
        Card::factory()->create(['column_id' => $aliceCol->id, 'title' => 'Secret Alpha Bug', 'issue_key' => 'FP-1']);

        $bobBoard = Board::factory()->create(['user_id' => $bob->id, 'name' => 'Bob Space', 'key_prefix' => 'BS']);
        $bobCol = Column::factory()->create(['board_id' => $bobBoard->id, 'name' => 'To do', 'position' => 0]);
        Card::factory()->create(['column_id' => $bobCol->id, 'title' => 'Secret Alpha Leak', 'issue_key' => 'BS-1']);

        Sanctum::actingAs($alice);

        $search = $this->getJson('/api/search?q=Alpha')->assertStatus(200);
        $this->assertCount(1, $search->json('items'));
        $this->assertSame('FP-1', $search->json('items.0.key'));

        $this->postJson("/api/boards/{$aliceBoard->id}/star")
            ->assertStatus(200)
            ->assertJsonPath('is_starred', true);

        $this->postJson("/api/boards/{$bobBoard->id}/star")->assertStatus(404);
        $this->getJson("/api/boards/{$bobBoard->id}/summary")->assertStatus(404);
        $this->getJson("/api/boards/{$bobBoard->id}/reports")->assertStatus(404);
        $this->getJson("/api/boards/{$bobBoard->id}/activity")->assertStatus(404);
    }

    public function test_activity_records_moves_and_summary_and_reports_compute_real_metrics()
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id, 'name' => 'Tracker', 'key_prefix' => 'TR']);
        $todo = Column::factory()->create(['board_id' => $board->id, 'name' => 'To do', 'position' => 0]);
        $done = Column::factory()->create(['board_id' => $board->id, 'name' => 'Done', 'position' => 1, 'is_done' => true]);

        Sanctum::actingAs($user);

        $cardId = $this->postJson("/api/columns/{$todo->id}/cards", [
            'title' => 'Fix login 500',
            'type' => 'Bug',
            'priority' => 'High',
            'due_date' => now()->addDays(3)->format('Y-m-d'),
        ])->assertStatus(201)->json('id');

        $this->postJson("/api/cards/{$cardId}/move", [
            'column_id' => $done->id,
            'position' => 0,
        ])->assertStatus(200);

        $summary = $this->getJson("/api/boards/{$board->id}/summary")->assertStatus(200);
        $this->assertSame(1, $summary->json('total_items'));
        $this->assertSame(1, $summary->json('completed_last_7_days'));
        $this->assertSame(1, $summary->json('created_last_7_days'));

        $reports = $this->getJson("/api/boards/{$board->id}/reports?days=14")->assertStatus(200);
        $this->assertSame(1, $reports->json('completed_count'));
        $this->assertNotNull($reports->json('cycle_time_hours'));
    }

    public function test_dashboard_layout_saved_filters_forms_and_ask_ai_unconfigured()
    {
        $user = User::factory()->create();
        $board = Board::factory()->create(['user_id' => $user->id, 'name' => 'Forms Board', 'key_prefix' => 'FB']);
        $col = Column::factory()->create(['board_id' => $board->id, 'name' => 'Inbox', 'position' => 0]);

        Sanctum::actingAs($user);

        // Layout persistence
        $layout = ['widgets' => [['id' => 'kpis', 'title' => 'Overview', 'span' => 2, 'visible' => true]]];
        $this->putJson("/api/boards/{$board->id}/dashboard-layout", ['layout' => $layout])
            ->assertStatus(200);
        $this->getJson("/api/boards/{$board->id}/dashboard-layout")
            ->assertStatus(200)
            ->assertJsonPath('layout.widgets.0.id', 'kpis');

        // Saved filters
        $filterId = $this->postJson('/api/saved-filters', [
            'name' => 'High Bugs',
            'board_id' => $board->id,
            'query_json' => ['type' => 'Bug', 'priority' => 'High'],
        ])->assertStatus(201)->json('id');

        $this->getJson('/api/saved-filters?board_id='.$board->id)
            ->assertStatus(200)
            ->assertJsonCount(1);

        $this->deleteJson("/api/saved-filters/{$filterId}")->assertStatus(204);

        // Form submission creates real work item
        $this->postJson("/api/boards/{$board->id}/forms/submit", [
            'column_id' => $col->id,
            'title' => 'Submitted via form',
            'type' => 'Feature',
            'priority' => 'Low',
        ])->assertStatus(201)->assertJsonPath('type', 'Feature');

        // Ask AI returns setup message when unconfigured
        $this->postJson('/api/ai/ask', ['prompt' => 'Summarize this board'])
            ->assertStatus(200)
            ->assertJsonPath('configured', false);

        // Integrations default to disconnected
        $this->getJson('/api/integrations')
            ->assertStatus(200)
            ->assertJsonFragment(['provider' => 'github', 'status' => 'disconnected']);
    }

    public function test_overview_endpoint_returns_real_owner_scoped_counts_and_critical_priority()
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $aliceBoard = Board::factory()->create(['user_id' => $alice->id, 'name' => 'Alpha', 'key_prefix' => 'AL']);
        $todo = Column::factory()->create(['board_id' => $aliceBoard->id, 'name' => 'To do', 'position' => 0]);
        $done = Column::factory()->create(['board_id' => $aliceBoard->id, 'name' => 'Done', 'position' => 1]);

        $bobBoard = Board::factory()->create(['user_id' => $bob->id, 'name' => 'Beta', 'key_prefix' => 'BE']);
        $bobCol = Column::factory()->create(['board_id' => $bobBoard->id, 'name' => 'To do', 'position' => 0]);
        Card::factory()->create(['column_id' => $bobCol->id, 'title' => 'Bob Bug', 'priority' => 'Critical']);

        Sanctum::actingAs($alice);

        $this->postJson("/api/columns/{$todo->id}/cards", [
            'title' => 'Overdue critical bug',
            'type' => 'Bug',
            'priority' => 'Critical',
            'due_date' => now()->subDays(2)->format('Y-m-d'),
        ])->assertStatus(201);

        $doneId = $this->postJson("/api/columns/{$todo->id}/cards", [
            'title' => 'Completed task',
            'type' => 'Task',
            'priority' => 'Medium',
        ])->assertStatus(201)->json('id');

        $this->postJson("/api/cards/{$doneId}/move", [
            'column_id' => $done->id,
            'position' => 0,
        ])->assertStatus(200);

        $overview = $this->getJson('/api/overview')->assertStatus(200);
        $this->assertSame(2, $overview->json('total_issues'));
        $this->assertSame(1, $overview->json('open_issues'));
        $this->assertSame(1, $overview->json('completed_issues'));
        $this->assertSame(1, $overview->json('overdue_issues'));
        $this->assertCount(2, $overview->json('recently_updated'));
    }
}
