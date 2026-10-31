<?php

namespace Tests\Unit;

use App\Sms\TwilioSmsProvider;
use Tests\TestCase;

class TwilioSmsProviderTest extends TestCase
{
    public function test_israeli_local_phone_becomes_e164(): void
    {
        $this->assertSame('+972501234567', TwilioSmsProvider::toE164('050-123-4567'));
        $this->assertSame('+972501234567', TwilioSmsProvider::toE164('+972501234567'));
        $this->assertSame('+972501234567', TwilioSmsProvider::toE164('972501234567'));
    }
}
