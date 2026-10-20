<?php

namespace App\Notifications;

use App\Models\ApplicantLead;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdSubmissionReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly ApplicantLead $lead) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ad = $this->lead->publishedAd;

        return (new MailMessage)
            ->subject('New ad submission')
            ->line("A courier submitted a request for {$ad?->title}.")
            ->action('Open ad', $ad ? route('dashboard.ads.show', $ad) : route('dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $ad = $this->lead->publishedAd;

        return [
            'kind' => 'ad_submission',
            'lead_id' => $this->lead->id,
            'published_ad_id' => $ad?->id,
            'title' => 'פנייה חדשה למודעה',
            'body' => $ad === null ? 'התקבלה פנייה חדשה.' : "התקבלה פנייה חדשה עבור {$ad->title}.",
            'url' => $ad === null ? route('dashboard', absolute: false) : route('dashboard.ads.show', $ad, false),
        ];
    }
}
