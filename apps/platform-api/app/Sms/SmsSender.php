<?php

namespace App\Sms;

use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;

/**
 * Picks the configured SMS provider and records delivery on domain.
 */
final class SmsSender
{
    public function __construct(
        private readonly SmsProvider $provider,
        private readonly DomainClient $domain,
    ) {}

    /**
     * @return array{provider: string, provider_message_id?: string, status: string, error?: string}
     */
    public function send(string $phone, string $body, string $purpose): array
    {
        $result = $this->provider->send($phone, $body, $purpose);

        $this->domain->call('IdentityService', 'RecordSmsDelivery', 'PLATFORM_API', [
            'phone' => $phone,
            'template_key' => $purpose,
            'provider' => (string) ($result['provider'] ?? config('sms.driver', 'mailpit')),
            'provider_message_id' => (string) ($result['provider_message_id'] ?? ''),
            'status' => (string) ($result['status'] ?? 'failed'),
            'error' => (string) ($result['error'] ?? ''),
        ]);

        if (($result['status'] ?? '') === 'failed') {
            throw new ProviderFailed((string) ($result['error'] ?? 'sms send failed'));
        }

        return $result;
    }
}
