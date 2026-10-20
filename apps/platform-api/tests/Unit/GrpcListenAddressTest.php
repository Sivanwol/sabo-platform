<?php

namespace Tests\Unit;

use App\Support\GrpcListenAddress;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GrpcListenAddressTest extends TestCase
{
    #[Test]
    public function it_defaults_to_ipv4_for_local_dev(): void
    {
        $previous = getenv('PLATFORM_API_GRPC_LISTEN');
        putenv('PLATFORM_API_GRPC_LISTEN');

        try {
            $this->assertSame('tcp://0.0.0.0:9002', GrpcListenAddress::platformApi());
        } finally {
            if ($previous === false) {
                putenv('PLATFORM_API_GRPC_LISTEN');
            } else {
                putenv('PLATFORM_API_GRPC_LISTEN='.$previous);
            }
        }
    }

    #[Test]
    public function it_uses_ipv6_when_set_for_railway_private_network(): void
    {
        $previous = getenv('PLATFORM_API_GRPC_LISTEN');
        putenv('PLATFORM_API_GRPC_LISTEN=tcp://[::]:9002');

        try {
            $this->assertSame('tcp://[::]:9002', GrpcListenAddress::platformApi());
        } finally {
            if ($previous === false) {
                putenv('PLATFORM_API_GRPC_LISTEN');
            } else {
                putenv('PLATFORM_API_GRPC_LISTEN='.$previous);
            }
        }
    }
}
