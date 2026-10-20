<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CreditsGrantedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $credits,
        public readonly string $source,
        public readonly ?int $ledgerEntryId = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('נוספו קרדיטים לחשבון שלך')
            ->line("{$this->credits} קרדיטים נוספו לחשבון Sabo שלך.")
            ->action('פתיחת לוח הבקרה', route('dashboard.credits'))
            ->line('אפשר להשתמש בקרדיטים לפרסום מודעות.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'credits_granted',
            'credits' => $this->credits,
            'source' => $this->source,
            'ledger_entry_id' => $this->ledgerEntryId,
            'title' => 'נוספו קרדיטים',
            'body' => "{$this->credits} קרדיטים נוספו לחשבון שלך.",
            'url' => route('dashboard.credits', absolute: false),
        ];
    }
}
