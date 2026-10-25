<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\WireError;

class WireErrorTest extends TestCase
{
    public function test_maps_validation_failed_so_grpc_client_will_not_retry(): void
    {
        $e = WireError::toException(ValidationFailed::class.': הנתונים אינם תקינים (contact_email)');

        $this->assertInstanceOf(ValidationFailed::class, $e);
        $this->assertFalse($e->errorCode->retryable());
        $this->assertSame('הנתונים אינם תקינים (contact_email)', $e->getMessage());
    }

    public function test_maps_forbidden_and_falls_back_to_provider_failed(): void
    {
        $this->assertInstanceOf(Forbidden::class, WireError::toException(Forbidden::class.': אין הרשאה'));
        $this->assertInstanceOf(ProviderFailed::class, WireError::toException('domain unreachable'));
    }
}
