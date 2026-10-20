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
        $previous = getenv('DOMAIN_GRPC_LISTEN');
        putenv('DOMAIN_GRPC_LISTEN');

        try {
            $this->assertSame('tcp://0.0.0.0:9001', GrpcListenAddress::domain());
        } finally {
            if ($previous === false) {
                putenv('DOMAIN_GRPC_LISTEN');
            } else {
                putenv('DOMAIN_GRPC_LISTEN='.$previous);
            }
        }
    }

    #[Test]
    public function it_uses_ipv6_when_set_for_railway_private_network(): void
    {
        $previous = getenv('DOMAIN_GRPC_LISTEN');
        putenv('DOMAIN_GRPC_LISTEN=tcp://[::]:9001');

        try {
            $this->assertSame('tcp://[::]:9001', GrpcListenAddress::domain());
        } finally {
            if ($previous === false) {
                putenv('DOMAIN_GRPC_LISTEN');
            } else {
                putenv('DOMAIN_GRPC_LISTEN='.$previous);
            }
        }
    }
}
