<?php

namespace App\Domain\Sms;

use App\Domain\Sms\Contracts\OutboundSmsService;
use App\Models\SmsDeliveryEvent;
use App\Support\OperationalLog;
use App\Support\RequestIds;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogOutboundSmsService implements OutboundSmsService
{
    /**
     * @return array{status: string, provider_message_id: string|null}
     */
    public function send(string $to, string $message, string $purpose = 'generic'): array
    {
        $messageId = 'log-'.Str::uuid()->toString();

        $event = SmsDeliveryEvent::query()->create([
            'purpose' => $purpose,
            'provider' => 'log',
            'recipient' => $to,
            'status' => 'sent',
            'provider_message_id' => $messageId,
            'context' => [
                'provider' => 'log',
                'app_env' => config('app.env'),
                'request_id' => RequestIds::requestId(),
                'correlation_id' => RequestIds::correlationId(),
            ],
            'sent_at' => now(),
        ]);

        OperationalLog::info('sms_logged', [
            'sms_delivery_event_id' => $event->id,
            'purpose' => $purpose,
            'provider' => 'log',
        ]);

        Log::info('Outbound SMS (log driver).', [
            'sms_delivery_event_id' => $event->id,
            'purpose' => $purpose,
        ]);

        return [
            'status' => 'logged',
            'provider_message_id' => $messageId,
        ];
    }
}
