<?php

namespace App\Sms;

/**
 * Outbound SMS delivery. Domain never sends; platform-api owns the wire.
 */
interface SmsProvider
{
    /**
     * @return array{provider: string, provider_message_id?: string, status: string, error?: string}
     */
    public function send(string $phone, string $body, string $purpose): array;
}
