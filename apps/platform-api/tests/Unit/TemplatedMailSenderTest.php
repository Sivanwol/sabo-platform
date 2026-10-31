<?php

namespace Tests\Unit;

use App\Mail\TemplatedMailSender;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Tests\TestCase;

class TemplatedMailSenderTest extends TestCase
{
    public function test_send_admin_staff_login_is_accepted(): void
    {
        $result = (new TemplatedMailSender)->send('admin', 'staff-login', 'ops@example.com', [
            'name' => 'מנהל',
            'code' => '12345678',
            'expires_minutes' => '10',
        ]);

        $this->assertTrue($result['accepted']);
        $this->assertSame('', $result['error']);
    }

    public function test_send_platform_password_reset_kind(): void
    {
        $result = (new TemplatedMailSender)->send('platform', 'password-reset', 'user@example.com', [
            'name' => 'עסק',
            'reset_url' => 'https://example.com/reset',
        ]);

        $this->assertTrue($result['accepted']);
    }

    public function test_send_platform_login_code(): void
    {
        $result = (new TemplatedMailSender)->send('platform', 'login-code', 'user@example.com', [
            'name' => 'Ada',
            'code' => '12345',
            'expires_minutes' => '10',
        ]);

        $this->assertTrue($result['accepted']);
    }

    public function test_preview_wraps_sabo_brand(): void
    {
        $preview = (new TemplatedMailSender)->preview('admin', 'password-reset');

        $this->assertStringContainsString('סאבו', $preview['html']);
        $this->assertNotSame('', $preview['subject']);
    }

    public function test_invalid_recipient_fails_validation(): void
    {
        $this->expectException(ValidationFailed::class);
        (new TemplatedMailSender)->send('admin', 'staff-login', 'not-an-email', [
            'name' => 'x',
            'code' => '1',
            'expires_minutes' => '10',
        ]);
    }
}
