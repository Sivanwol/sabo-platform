<?php

namespace App\Notifications;

use App\Models\PublishedAd;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MatchingAdPublishedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly PublishedAd $ad) {}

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
            ->subject('New matching delivery ad')
            ->line("A new delivery ad may fit you: {$this->ad->title}.")
            ->action('Open board', route('board'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'matching_ad',
            'published_ad_id' => $this->ad->id,
            'title' => 'מודעה חדשה מתאימה',
            'body' => "פורסמה מודעה חדשה: {$this->ad->title}.",
            'url' => route('board', absolute: false),
        ];
    }
}
