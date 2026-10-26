<?php

namespace Tests\Unit;

use App\Grpc\DomainGateway;
use Illuminate\Support\Facades\Cache;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class DomainGatewayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_rows_come_from_the_domain_worker(): void
    {
        $domain = new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                if ($service === 'IdentityService' && $rpc === 'AuthenticateStaff') {
                    return [
                        'user_id' => 'user-1',
                        'name' => 'Admin',
                        'email' => (string) $payload['email'],
                        'roles' => ['admin'],
                    ];
                }

                if ($service === 'StaffDashboardService' && $rpc === 'GetUserStats') {
                    return [
                        'total_users' => 4,
                        'businesses' => 2,
                        'couriers' => 2,
                        'daily' => [
                            ['date' => '2026-10-23', 'businesses' => 1, 'couriers' => 0],
                        ],
                    ];
                }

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
        $staff = $gateway->authenticateStaff('admin@example.com', 'password');
        $this->assertSame('user-1', $staff['user_id']);
        $this->assertSame(['admin'], $staff['roles']);
        $stats = $gateway->userStats();
        $this->assertSame(4, $stats['total_users']);
        $this->assertSame(2, $stats['businesses']);
        $this->assertSame(2, $stats['couriers']);
        $this->assertSame('2026-10-23', $stats['daily'][0]['date']);
    }
}
