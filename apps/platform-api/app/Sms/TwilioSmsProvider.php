<?php

namespace App\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Twilio Programmable Messaging via REST (no twilio/sdk).
 */
final class TwilioSmsProvider implements SmsProvider
{
    /**
     * @return array{provider: string, provider_message_id?: string, status: string, error?: string}
     */
    public function send(string $phone, string $body, string $purpose): array
    {
        $sid = (string) config('sms.twilio.account_sid', '');
        $token = (string) config('sms.twilio.auth_token', '');
        $from = (string) config('sms.twilio.from', '');
        $messagingSid = (string) config('sms.twilio.messaging_service_sid', '');

        if ($sid === '' || $token === '') {
            return [
                'provider' => 'twilio',
                'status' => 'failed',
                'error' => 'twilio credentials missing',
            ];
        }

        $form = [
            'To' => self::toE164($phone),
            'Body' => $body,
        ];
        if ($messagingSid !== '') {
            $form['MessagingServiceSid'] = $messagingSid;
        } elseif ($from !== '') {
            $form['From'] = $from;
        } else {
            return [
                'provider' => 'twilio',
                'status' => 'failed',
                'error' => 'twilio from or messaging_service_sid required',
            ];
        }

        try {
            $response = Http::asForm()
                ->withBasicAuth($sid, $token)
                ->connectTimeout(3)
                ->timeout(10)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", $form);

            if (! $response->successful()) {
                return [
                    'provider' => 'twilio',
                    'status' => 'failed',
                    'error' => (string) ($response->json('message') ?? $response->body()),
                ];
            }

            return [
                'provider' => 'twilio',
                'provider_message_id' => (string) ($response->json('sid') ?? ''),
                'status' => 'sent',
            ];
        } catch (Throwable $e) {
            return [
                'provider' => 'twilio',
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Israeli local numbers → E.164 (+972…).
     */
    public static function toE164(string $phone): string
    {
        $trimmed = trim($phone);
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if (str_starts_with($trimmed, '+')) {
            return '+'.$digits;
        }
        if (str_starts_with($digits, '972')) {
            return '+'.$digits;
        }
        if (str_starts_with($digits, '0')) {
            return '+972'.substr($digits, 1);
        }

        return $digits === '' ? '' : '+972'.$digits;
    }
}
