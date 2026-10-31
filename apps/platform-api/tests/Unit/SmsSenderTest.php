<?php

namespace Tests\Unit;

use App\Sms\SmsProvider;
use App\Sms\SmsSender;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class SmsSenderTest extends TestCase
{
    /** @var list<array{service: string, rpc: string, caller: string, payload: array<string, mixed>}> */
    public array $recorded = [];

    public function test_records_delivery_after_send(): void
    {
        $this->recorded = [];
        $test = $this;

        $domain = new class($test) extends DomainClient
        {
            public function __construct(private SmsSenderTest $test)
            {
                parent::__construct('fake:1');
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                $this->test->recorded[] = compact('service', 'rpc', 'caller', 'payload');

                return [];
            }
        };

        $provider = new class implements SmsProvider
        {
            public function send(string $phone, string $body, string $purpose): array
            {
                return [
                    'provider' => 'mailpit',
                    'provider_message_id' => 'm1',
                    'status' => 'mirrored',
                ];
            }
        };

        $result = (new SmsSender($provider, $domain))->send('0501234567', 'code 12345', 'platform.login_code');

        $this->assertSame('mirrored', $result['status']);
        $this->assertCount(1, $this->recorded);
        $this->assertSame('IdentityService', $this->recorded[0]['service']);
        $this->assertSame('RecordSmsDelivery', $this->recorded[0]['rpc']);
        $this->assertSame('PLATFORM_API', $this->recorded[0]['caller']);
        $this->assertSame('platform.login_code', $this->recorded[0]['payload']['template_key']);
        $this->assertSame('mailpit', $this->recorded[0]['payload']['provider']);
        $this->assertSame('mirrored', $this->recorded[0]['payload']['status']);
    }
}
