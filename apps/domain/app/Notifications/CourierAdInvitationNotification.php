<?php

namespace App\Notifications;

use App\Models\PublishedAdInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class CourierAdInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly PublishedAdInvitation $invitation) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $ad = $this->invitation->publishedAd;

        return (new MailMessage)
            ->subject('הזמנה אישית למודעת משלוח')
            ->line($ad === null ? 'קיבלת הזמנה אישית למודעת משלוח.' : "קיבלת הזמנה אישית למודעה: {$ad->title}.")
            ->line($this->invitation->message)
            ->action('פתיחת המודעה', $this->invitationUrl());
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $ad = $this->invitation->publishedAd;

        return [
            'kind' => 'courier_ad_invitation',
            'invitation_id' => $this->invitation->id,
            'published_ad_id' => $ad?->id,
            'title' => 'הזמנה אישית למודעה',
            'body' => $ad === null ? $this->invitation->message : "{$ad->title}: {$this->invitation->message}",
            'url' => $this->invitationPath(),
        ];
    }

    private function invitationUrl(): string
    {
        return url($this->invitationPath());
    }

    private function invitationPath(): string
    {
        $ad = $this->invitation->publishedAd;

        if ($ad === null) {
            return route('home', absolute: false);
        }

        return route('ads.show', [
            'publicCode' => $ad->support_code,
            'slug' => Str::slug($ad->title) ?: 'ad',
            'invitation' => $this->invitation->id,
        ], false);
    }
}
