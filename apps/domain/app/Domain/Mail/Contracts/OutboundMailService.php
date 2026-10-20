<?php

namespace App\Domain\Mail\Contracts;

use Throwable;

interface OutboundMailService
{
    /**
     * @param  string|array<int, string>  $recipients
     * @param  array<string, mixed>  $context
     * @param  array<int, array{disk: string, path: string, name?: string|null, mime?: string|null}>  $attachments
     *
     * @throws Throwable
     */
    public function sendTemplate(string $templateKey, string|array $recipients, array $context = [], array $attachments = []): void;
}
