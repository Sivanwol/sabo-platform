<?php

namespace App\Notifications;

use App\Models\ApplicantLead;
use App\Models\PublishedAd;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class CourierHiredNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly PublishedAd $publishedAd,
        public readonly ApplicantLead $lead,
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
            ->subject('You were hired for a delivery ad')
            ->line("You were hired for {$this->publishedAd->title}.")
            ->action('View ad', route('ads.show', [
                'publicCode' => $this->publishedAd->support_code,
                'slug' => Str::slug($this->publishedAd->title) ?: 'ad',
            ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'courier_hired',
            'lead_id' => $this->lead->id,
            'published_ad_id' => $this->publishedAd->id,
            'title' => 'גויסת למודעה',
            'body' => "סומנת כגיוס עבור {$this->publishedAd->title}.",
            'url' => route('ads.show', [
                'publicCode' => $this->publishedAd->support_code,
                'slug' => Str::slug($this->publishedAd->title) ?: 'ad',
            ], false),
        ];
    }
}
