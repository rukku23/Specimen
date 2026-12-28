<?php

namespace App\Console\Commands;

use App\Models\Card;
use App\Notifications\BugDueReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SendBugDueReminders extends Command
{
    protected $signature = 'specimen:send-reminders';

    protected $description = 'Send due-soon (24h) and daily overdue email reminders for unresolved bugs';

    public function handle(): int
    {
        $tz = 'Asia/Kolkata';
        $now = Carbon::now($tz);
        $today = $now->copy()->startOfDay();
        $todayDate = $today->format('Y-m-d');
        $tomorrow = $now->copy()->addHours(24);

        $cards = Card::query()
            ->whereNotNull('due_date')
            ->whereNotNull('assignee_name')
            ->where('assignee_name', '!=', '')
            ->whereNull('resolved_at')
            ->whereNull('completed_at')
            ->whereHas('column', fn ($q) => $q->where('is_done', false))
            ->with('column.board.user')
            ->get();

        $sent = 0;

        foreach ($cards as $card) {
            $owner = $card->column?->board?->user;
            if (! $owner || ! ($owner->email_reminders_enabled ?? true)) {
                continue;
            }

            // Recipient must be a registered user with board access matching assignee_name
            $assignee = strtolower(trim((string) $card->assignee_name));
            $matchesOwner = $assignee === strtolower(trim((string) $owner->name))
                || $assignee === strtolower(trim((string) $owner->email));

            if (! $matchesOwner) {
                continue;
            }

            $dueDateStr = $card->due_date->format('Y-m-d');
            $dueEndOfDay = Carbon::parse($dueDateStr, $tz)->endOfDay();
            $issueKey = $card->issue_key ?? ('SP-'.$card->id);
            $boardId = $card->column->board_id;

            // Overdue: due_date < today (Asia/Kolkata)
            if ($dueEndOfDay->lt($today)) {
                $alreadySentToday = DB::table('bug_reminder_logs')
                    ->where('card_id', $card->id)
                    ->where('user_id', $owner->id)
                    ->where('due_date', $dueDateStr)
                    ->where('reminder_type', 'overdue')
                    ->where('sent_date', $todayDate)
                    ->exists();

                if (! $alreadySentToday) {
                    try {
                        $owner->notify(new BugDueReminderNotification(
                            $card->id,
                            $issueKey,
                            $card->title,
                            'overdue',
                            $dueDateStr,
                            $boardId
                        ));
                        DB::table('bug_reminder_logs')->insert([
                            'card_id' => $card->id,
                            'user_id' => $owner->id,
                            'due_date' => $dueDateStr,
                            'reminder_type' => 'overdue',
                            'sent_date' => $todayDate,
                            'sent_at' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $sent++;
                    } catch (\Throwable $e) {
                        // Do not record as sent if dispatch failed
                    }
                }
                continue;
            }

            // Due soon: within 24 hours
            if ($dueEndOfDay->lte($tomorrow)) {
                $alreadySent = DB::table('bug_reminder_logs')
                    ->where('card_id', $card->id)
                    ->where('user_id', $owner->id)
                    ->where('due_date', $dueDateStr)
                    ->where('reminder_type', 'due_soon')
                    ->exists();

                if (! $alreadySent) {
                    try {
                        $owner->notify(new BugDueReminderNotification(
                            $card->id,
                            $issueKey,
                            $card->title,
                            'due_soon',
                            $dueDateStr,
                            $boardId
                        ));
                        DB::table('bug_reminder_logs')->insert([
                            'card_id' => $card->id,
                            'user_id' => $owner->id,
                            'due_date' => $dueDateStr,
                            'reminder_type' => 'due_soon',
                            'sent_date' => $todayDate,
                            'sent_at' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $sent++;
                    } catch (\Throwable $e) {
                        // Do not record as sent if dispatch failed
                    }
                }
            }
        }

        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
