<?php

namespace App\Domain\Sms\Contracts;

use Throwable;

interface OutboundSmsService
{
    /**
     * Deliver a single SMS message and return the provider result.
     *
     * @return array{status: string, provider_message_id: string|null}
     *
     * @throws Throwable
     */
    public function send(string $to, string $message, string $purpose = 'generic'): array;
}
