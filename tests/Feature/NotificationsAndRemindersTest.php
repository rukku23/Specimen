<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\BugDueReminderNotification;
use App\Notifications\BugUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsAndRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_soon_and_overdue_reminders_respect_resolution_and_daily_dedup(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email_reminders_enabled' => true]);
        $board = $user->boards()->create(['name' => 'Tracker']);
        $todo = $board->columns()->create(['name' => 'To Do', 'position' => 0, 'is_done' => false]);
        $done = $board->columns()->create(['name' => 'Done', 'position' => 1, 'is_done' => true]);

        $dueSoonCard = $todo->cards()->create([
            'title' => 'Due tomorrow',
            'position' => 0,
            'issue_key' => 'TR-1',
            'assignee_name' => $user->name,
            'due_date' => now('Asia/Kolkata')->format('Y-m-d'),
        ]);

        $overdueCard = $todo->cards()->create([
            'title' => 'Already overdue',
            'position' => 1,
            'issue_key' => 'TR-2',
            'assignee_name' => $user->name,
            'due_date' => now('Asia/Kolkata')->subDays(2)->format('Y-m-d'),
        ]);

        $unassignedCard = $todo->cards()->create([
            'title' => 'Unassigned overdue',
            'position' => 2,
            'issue_key' => 'TR-4',
            'due_date' => now('Asia/Kolkata')->subDays(2)->format('Y-m-d'),
        ]);

        $resolvedCard = $done->cards()->create([
            'title' => 'Resolved overdue',
            'position' => 0,
            'issue_key' => 'TR-3',
            'assignee_name' => $user->name,
            'due_date' => now('Asia/Kolkata')->subDays(2)->format('Y-m-d'),
            'resolved_at' => now()->subDay(),
        ]);

        $this->artisan('specimen:send-reminders')->assertExitCode(0);

        Notification::assertSentToTimes($user, BugDueReminderNotification::class, 2);

        // Running again immediately should not duplicate due_soon or overdue reminders
        $this->artisan('specimen:send-reminders')->assertExitCode(0);
        Notification::assertSentToTimes($user, BugDueReminderNotification::class, 2);

        $this->assertDatabaseHas('bug_reminder_logs', [
            'card_id' => $dueSoonCard->id,
            'user_id' => $user->id,
            'reminder_type' => 'due_soon',
        ]);
        $this->assertDatabaseHas('bug_reminder_logs', [
            'card_id' => $overdueCard->id,
            'user_id' => $user->id,
            'reminder_type' => 'overdue',
        ]);
        $this->assertDatabaseMissing('bug_reminder_logs', [
            'card_id' => $unassignedCard->id,
        ]);
        $this->assertDatabaseMissing('bug_reminder_logs', [
            'card_id' => $resolvedCard->id,
        ]);
    }

    public function test_notification_preferences_and_board_access_control(): void
    {
        $owner = User::factory()->create(['email_updates_enabled' => false]);
        $other = User::factory()->create(['email_updates_enabled' => true]);
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/user/notification-preferences', [
                'email_updates_enabled' => true,
                'email_reminders_enabled' => false,
            ])
            ->assertOk()
            ->assertJson([
                'email_updates_enabled' => true,
                'email_reminders_enabled' => false,
            ]);

        $board = $owner->boards()->create(['name' => 'Private']);
        $col = $board->columns()->create(['name' => 'To Do', 'position' => 0]);
        $card = $col->cards()->create(['title' => 'Secret bug', 'position' => 0, 'issue_key' => 'PR-1']);

        $notification = new BugUpdatedNotification(
            $card->id,
            'PR-1',
            'Secret bug',
            'priority changed',
            $owner->name,
            $board->name,
            $board->id
        );

        // Owner has access and email_updates_enabled = true
        $this->assertSame(['mail'], $notification->via($owner->fresh()));

        // Other user has no board access -> must not receive email
        $this->assertSame([], $notification->via($other));
    }
}
