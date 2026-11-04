<?php

namespace App\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * GlobalSMS REST API (https://api.globalsms.co.il/v1/send-sms). No SDK.
 */
final class GlobalSmsProvider implements SmsProvider
{
    /**
     * @return array{provider: string, provider_message_id?: string, status: string, error?: string}
     */
    public function send(string $phone, string $body, string $purpose): array
    {
        $apiKey = (string) config('sms.globalsms.api_key', '');
        $sender = (string) config('sms.globalsms.sender', '');
        $url = (string) config('sms.globalsms.url', 'https://api.globalsms.co.il/v1/send-sms');

        if ($apiKey === '') {
            return [
                'provider' => 'globalsms',
                'status' => 'failed',
                'error' => 'globalsms api_key missing',
            ];
        }

        if ($sender === '') {
            return [
                'provider' => 'globalsms',
                'status' => 'failed',
                'error' => 'globalsms sender missing',
            ];
        }

        $recipients = self::toLocal($phone);
        if ($recipients === '') {
            return [
                'provider' => 'globalsms',
                'status' => 'failed',
                'error' => 'globalsms recipients empty',
            ];
        }

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->post($url, [
                    'apiKey' => $apiKey,
                    'sender' => $sender,
                    'recipients' => $recipients,
                    'message' => $body,
                ]);

            if (! $response->successful()) {
                return [
                    'provider' => 'globalsms',
                    'status' => 'failed',
                    'error' => (string) ($response->json('message') ?? $response->json('error') ?? $response->body()),
                ];
            }

            // ponytail: response schema is account-gated; pin messageId/error keys once login docs are available.
            $json = $response->json();
            if (is_array($json)) {
                $error = $json['error'] ?? $json['Error'] ?? null;
                if (is_string($error) && $error !== '') {
                    return [
                        'provider' => 'globalsms',
                        'status' => 'failed',
                        'error' => $error,
                    ];
                }

                $messageId = $json['messageId']
                    ?? $json['message_id']
                    ?? $json['id']
                    ?? $json['MessageId']
                    ?? '';
            } else {
                $messageId = '';
            }

            return [
                'provider' => 'globalsms',
                'provider_message_id' => (string) $messageId,
                'status' => 'sent',
            ];
        } catch (Throwable $e) {
            return [
                'provider' => 'globalsms',
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Israeli numbers → local 05… form (GlobalSMS recipients example).
     */
    public static function toLocal(string $phone): string
    {
        $trimmed = trim($phone);
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '972')) {
            return '0'.substr($digits, 3);
        }

        if (str_starts_with($digits, '0')) {
            return $digits;
        }

        return '0'.$digits;
    }
}
