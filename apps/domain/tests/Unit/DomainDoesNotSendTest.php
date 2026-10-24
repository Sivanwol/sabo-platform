<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DomainDoesNotSendTest extends TestCase
{
    public function test_domain_does_not_ship_a_twilio_sms_client(): void
    {
        $this->assertFileDoesNotExist(dirname(__DIR__, 2).'/app/Domain/Sms/TwilioOutboundSmsService.php');
    }

    public function test_matching_courier_notifier_does_not_call_notify(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Domain/Publishing/MatchingCourierNotifier.php');
        $this->assertStringNotContainsString('->notify(', $source);
    }
}
