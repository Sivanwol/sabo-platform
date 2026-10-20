<?php

namespace App\Notifications;

use App\Models\PublishedAd;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ScheduledAdPublishFailedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly PublishedAd $publishedAd) {}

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
            ->subject('Scheduled ad could not publish')
            ->line("Your scheduled ad \"{$this->publishedAd->title}\" could not publish due to insufficient credits.")
            ->action('Open dashboard', route('dashboard.ads.show', $this->publishedAd));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'scheduled_ad_publish_failed',
            'published_ad_id' => $this->publishedAd->id,
            'title' => 'פרסום מתוזמן נכשל',
            'body' => "למודעה \"{$this->publishedAd->title}\" אין מספיק קרדיטים לפרסום. המודעה נשארה מתוזמנת.",
            'url' => route('dashboard.ads.show', $this->publishedAd, false),
        ];
    }
}
