<?php

namespace Tests\Unit;

use App\Domain\Mail\LaravelOutboundMailService;
use PHPUnit\Framework\TestCase;

class DomainDoesNotSendTest extends TestCase
{
    public function test_mail_is_recorded_and_not_sent(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Domain/Mail/LaravelOutboundMailService.php');
        $this->assertStringNotContainsString('Mail::', $source);
        $this->assertFileDoesNotExist(dirname(__DIR__, 2).'/app/Domain/Sms/TwilioOutboundSmsService.php');

        LaravelOutboundMailService::$pending = [];
        (new LaravelOutboundMailService)->sendTemplate('auth.password_reset', 'a@example.com');
        $this->assertSame('auth.password_reset', LaravelOutboundMailService::$pending[0]['template']);
    }

    public function test_notifier_does_not_call_notify(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Domain/Publishing/MatchingCourierNotifier.php');
        $this->assertStringNotContainsString('->notify(', $source);
    }
}
