<?php

namespace App\Domain\Fulfillment;

use App\Domain\Fulfillment\Contracts\TransactionalMailer;
use App\Domain\Fulfillment\Exceptions\FulfillmentExportHasNoRecipients;
use App\Domain\Mail\Contracts\OutboundMailService;
use App\Models\FulfillmentExport;
use App\Support\OperationalLog;
use App\Support\PostHogAnalytics;

class LaravelTransactionalMailer implements TransactionalMailer
{
    public function __construct(private readonly OutboundMailService $mail) {}

    public function sendFulfillmentExport(FulfillmentExport $export): void
    {
        $export->loadMissing(['publishedAd', 'advertiserProfile']);

        $recipients = is_array($export->recipients) ? array_values(array_filter($export->recipients)) : [];

        if ($recipients === []) {
            throw FulfillmentExportHasNoRecipients::forExport($export->id);
        }

        $this->mail->sendTemplate(
            'fulfillment.export_ready',
            $recipients,
            [
                'ad' => [
                    'public_number' => $export->publishedAd?->public_number,
                ],
                'advertiser' => [
                    'name' => $export->advertiserProfile?->display_name,
                ],
            ],
            [[
                'disk' => $export->disk,
                'path' => $export->path,
                'name' => $export->filename,
                'mime' => 'text/csv',
            ]],
        );

        $export->forceFill([
            'status' => 'sent',
            'mail_payload' => [
                'mailer' => config('mail.default'),
                'template_key' => 'fulfillment.export_ready',
            ],
            'sent_at' => now(),
        ])->save();
        app(PostHogAnalytics::class)->capture('fulfillment_export_created', [
            'fulfillment_export_id' => $export->id,
            'published_ad_id' => $export->published_ad_id,
            'advertiser_profile_id' => $export->advertiser_profile_id,
            'recipient_count' => count($recipients),
        ], important: true);
        OperationalLog::info('fulfillment_export_created', [
            'fulfillment_export_id' => $export->id,
            'published_ad_id' => $export->published_ad_id,
            'advertiser_profile_id' => $export->advertiser_profile_id,
            'recipient_count' => count($recipients),
            'mailer' => config('mail.default'),
        ]);
    }
}
