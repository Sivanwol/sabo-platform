<?php

namespace Tests\Unit;

use App\Sms\GlobalSmsProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GlobalSmsProviderTest extends TestCase
{
    public function test_israeli_numbers_become_local(): void
    {
        $this->assertSame('0501234567', GlobalSmsProvider::toLocal('050-123-4567'));
        $this->assertSame('0501234567', GlobalSmsProvider::toLocal('+972501234567'));
        $this->assertSame('0501234567', GlobalSmsProvider::toLocal('972501234567'));
        $this->assertSame('0501234567', GlobalSmsProvider::toLocal('0501234567'));
    }

    public function test_missing_api_key_fails_without_http(): void
    {
        config([
            'sms.globalsms.api_key' => '',
            'sms.globalsms.sender' => 'Sabo',
        ]);
        Http::fake();

        $result = (new GlobalSmsProvider)->send('0501234567', 'code 1234', 'platform.login_code');

        $this->assertSame('globalsms', $result['provider']);
        $this->assertSame('failed', $result['status']);
        $this->assertSame('globalsms api_key missing', $result['error']);
        Http::assertNothingSent();
    }

    public function test_missing_sender_fails_without_http(): void
    {
        config([
            'sms.globalsms.api_key' => 'test-key',
            'sms.globalsms.sender' => '',
        ]);
        Http::fake();

        $result = (new GlobalSmsProvider)->send('0501234567', 'code 1234', 'platform.login_code');

        $this->assertSame('failed', $result['status']);
        $this->assertSame('globalsms sender missing', $result['error']);
        Http::assertNothingSent();
    }

    public function test_send_posts_json_payload_to_globalsms(): void
    {
        config([
            'sms.globalsms.api_key' => 'test-key',
            'sms.globalsms.sender' => 'Sabo',
            'sms.globalsms.url' => 'https://api.globalsms.co.il/v1/send-sms',
        ]);
        Http::fake([
            'api.globalsms.co.il/*' => Http::response(['messageId' => 'gsm-1'], 200),
        ]);

        $result = (new GlobalSmsProvider)->send('+972501234567', 'קוד האימות שלך הוא: 482910', 'platform.login_code');

        $this->assertSame('globalsms', $result['provider']);
        $this->assertSame('sent', $result['status']);
        $this->assertSame('gsm-1', $result['provider_message_id']);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.globalsms.co.il/v1/send-sms'
                && $request['apiKey'] === 'test-key'
                && $request['sender'] === 'Sabo'
                && $request['recipients'] === '0501234567'
                && $request['message'] === 'קוד האימות שלך הוא: 482910';
        });
    }
}
