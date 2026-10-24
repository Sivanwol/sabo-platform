<?php

namespace Tests\Unit;

use App\Grpc\PlatformApiGateway;
use App\Support\StaffAdminMail;
use Tests\TestCase;

class StaffAdminMailTest extends TestCase
{
    public function test_send_staff_login_code_calls_platform_send(): void
    {
        $calls = [];
        $mail = new StaffAdminMail(new PlatformApiGateway(transport: function (string $service, string $rpc, array $payload) use (&$calls): array {
            $calls[] = [$service, $rpc, $payload];

            return ['accepted' => true, 'provider_message_id' => '', 'error' => ''];
        }));

        $this->assertTrue($mail->sendStaffLoginCode([
            'email' => 'a@example.com',
            'name' => 'A',
            'code' => '12345678',
            'expires_minutes' => 10,
        ]));

        $this->assertSame('MailService', $calls[0][0]);
        $this->assertSame('Send', $calls[0][1]);
        $this->assertSame('admin', $calls[0][2]['kind']);
        $this->assertSame('staff-login', $calls[0][2]['template']);
        $this->assertSame('12345678', $calls[0][2]['data']['code']);
    }

    public function test_empty_code_skips_send(): void
    {
        $calls = [];
        $mail = new StaffAdminMail(new PlatformApiGateway(transport: function () use (&$calls): array {
            $calls[] = true;

            return ['accepted' => true];
        }));

        $this->assertTrue($mail->sendStaffLoginCode([
            'email' => 'a@example.com',
            'name' => 'A',
            'code' => '',
            'expires_minutes' => 10,
        ]));
        $this->assertSame([], $calls);
    }
}
