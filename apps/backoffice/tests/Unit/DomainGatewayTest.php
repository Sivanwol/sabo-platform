<?php

namespace Tests\Unit;

use App\Grpc\DomainGateway;
use PHPUnit\Framework\TestCase;
use Sabo\Contracts\DomainClient;

class DomainGatewayTest extends TestCase
{
    public function test_rows_come_from_the_domain_worker(): void
    {
        $domain = new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload): array
            {
                return [
                    'key' => 'home',
                    'title' => 'Sabo',
                    'items' => [['id' => '1', 'name' => 'Haifa']],
                ];
            }
        };

        $gateway = new DomainGateway(domain: $domain);

        $this->assertSame('home', $gateway->seoPages()[0]['key']);
        $this->assertSame('Haifa', $gateway->listResource('CitiesResource')[0]['name']);
    }
}
