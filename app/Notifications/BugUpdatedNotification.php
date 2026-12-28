<?php

namespace App\Notifications;

use App\Models\Card;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BugUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public int $cardId,
        public string $issueKey,
        public string $title,
        public string $changeSummary,
        public string $actorName,
        public string $boardName,
        public int $boardId
    ) {
    }

    public function via($notifiable): array
    {
        $card = Card::with('column.board')->find($this->cardId);
        if (! $card || ! $card->column || ! $card->column->board) {
            return [];
        }

        // Recheck board access before queued delivery
        if ((int) $card->column->board->user_id !== (int) $notifiable->id) {
            return [];
        }

        if (! ($notifiable->email_updates_enabled ?? true)) {
            return [];
        }

        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = url("/boards/{$this->boardId}/board?card={$this->cardId}");

        return (new MailMessage)
            ->subject("[{$this->issueKey}] {$this->title}")
            ->greeting("Hi {$notifiable->name},")
            ->line("{$this->actorName} updated **{$this->issueKey}: {$this->title}** on **{$this->boardName}**.")
            ->line("Change: {$this->changeSummary}")
            ->action('View Bug in Specimen', $url)
            ->line('You can manage your email preferences in Specimen Settings.');
    }
}
