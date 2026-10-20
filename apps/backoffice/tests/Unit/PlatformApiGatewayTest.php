<?php

namespace Tests\Unit;

use App\Grpc\PlatformApiGateway;
use PHPUnit\Framework\TestCase;

class PlatformApiGatewayTest extends TestCase
{
    public function test_invalidate_marketing_uses_cache_service_rpc(): void
    {
        $seen = [];
        $gateway = new PlatformApiGateway(
            address: 'platform-api:9002',
            transport: function (string $service, string $rpc, array $payload) use (&$seen): array {
                $seen = compact('service', 'rpc', 'payload');

                return ['invalidated' => true];
            },
        );

        $gateway->invalidateMarketing();

        $this->assertSame('CacheService', $seen['service']);
        $this->assertSame('InvalidateMarketing', $seen['rpc']);
        $this->assertSame([], $seen['payload']);
    }
}
