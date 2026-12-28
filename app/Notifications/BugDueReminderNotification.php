<?php

namespace App\Notifications;

use App\Models\Card;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BugDueReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public int $cardId,
        public string $issueKey,
        public string $title,
        public string $reminderType, // 'due_soon' | 'overdue'
        public string $dueDate,
        public int $boardId
    ) {
    }

    public function via($notifiable): array
    {
        $card = Card::with('column.board')->find($this->cardId);
        if (! $card || ! $card->column || ! $card->column->board) {
            return [];
        }

        // Recheck board access and unresolved status before queued delivery
        if ((int) $card->column->board->user_id !== (int) $notifiable->id) {
            return [];
        }

        if ($card->resolved_at !== null || $card->completed_at !== null || ($card->column->is_done ?? false)) {
            return [];
        }

        if (! ($notifiable->email_reminders_enabled ?? true)) {
            return [];
        }

        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = url("/boards/{$this->boardId}/board?card={$this->cardId}");
        $subjectPrefix = $this->reminderType === 'overdue' ? 'Overdue' : 'Due soon';

        return (new MailMessage)
            ->subject("[{$subjectPrefix}] {$this->issueKey}: {$this->title}")
            ->greeting("Hi {$notifiable->name},")
            ->line(
                $this->reminderType === 'overdue'
                    ? "**{$this->issueKey}: {$this->title}** is overdue (due {$this->dueDate})."
                    : "**{$this->issueKey}: {$this->title}** is due within 24 hours ({$this->dueDate})."
            )
            ->action('Open Bug in Specimen', $url)
            ->line('You can manage your reminder preferences in Specimen Settings.');
    }
}
