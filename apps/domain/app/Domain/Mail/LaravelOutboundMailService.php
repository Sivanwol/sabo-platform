<?php

namespace App\Domain\Mail;

use App\Domain\Mail\Contracts\OutboundMailService;

/**
 * Records a mail request. The domain does not send mail; platform-api does.
 */
class LaravelOutboundMailService implements OutboundMailService
{
    /** @var list<array{template: string, recipients: string|array<int, string>}> */
    public static array $pending = [];

    /**
     * @param  string|array<int, string>  $recipients
     * @param  array<string, mixed>  $context
     * @param  array<int, array{disk: string, path: string, name?: string|null, mime?: string|null}>  $attachments
     */
    public function sendTemplate(string $templateKey, string|array $recipients, array $context = [], array $attachments = []): void
    {
        self::$pending[] = [
            'template' => $templateKey,
            'recipients' => $recipients,
        ];
    }
}
