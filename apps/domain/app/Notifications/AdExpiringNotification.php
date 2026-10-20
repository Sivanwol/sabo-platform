<?php

namespace App\Notifications;

use App\Models\PublishedAd;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdExpiringNotification extends Notification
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
            ->subject('Your ad is about to expire')
            ->line("Your ad \"{$this->ad->title}\" is about to expire.")
            ->line('Extend it from your dashboard to keep it live.')
            ->action('Open dashboard', route('dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'ad_expiring',
            'published_ad_id' => $this->ad->id,
            'title' => 'המודעה שלך עומדת לפוג',
            'body' => "המודעה \"{$this->ad->title}\" עומדת לפוג. ניתן להאריך אותה מלוח הבקרה.",
            'url' => route('dashboard', absolute: false),
        ];
    }
}
