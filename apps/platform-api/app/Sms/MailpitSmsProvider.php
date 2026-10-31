<?php

namespace App\Sms;

use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Local/develop SMS mirror: deliver the SMS body as email into Mailpit.
 */
final class MailpitSmsProvider implements SmsProvider
{
    /**
     * @return array{provider: string, provider_message_id?: string, status: string, error?: string}
     */
    public function send(string $phone, string $body, string $purpose): array
    {
        $to = (string) config('sms.mailpit.to', 'sms@localhost');
        if ($to === '') {
            return [
                'provider' => 'mailpit',
                'status' => 'failed',
                'error' => 'sms.mailpit.to is empty',
            ];
        }

        $subject = '[SMS] '.$phone.($purpose !== '' ? ' · '.$purpose : '');
        $text = "To: {$phone}\nPurpose: {$purpose}\n\n{$body}";

        try {
            Mail::raw($text, function ($message) use ($to, $subject): void {
                $message->to($to)->subject($subject);
            });

            return [
                'provider' => 'mailpit',
                'provider_message_id' => '',
                'status' => 'mirrored',
            ];
        } catch (Throwable $e) {
            return [
                'provider' => 'mailpit',
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }
}
