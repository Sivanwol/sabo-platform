<?php

namespace Tests\Unit;

use App\Auth\StaffUserProvider;
use App\Grpc\DomainGateway;
use App\Models\StaffUser;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class StaffUserProviderTest extends TestCase
{
    public function test_validate_credentials_hydrates_staff_user_from_domain(): void
    {
        $domain = new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return [
                    'user_id' => 'user-1',
                    'name' => 'Admin',
                    'email' => (string) $payload['email'],
                    'roles' => ['admin'],
                ];
            }
        };

        $provider = new StaffUserProvider(new DomainGateway(domain: $domain));
        $user = $provider->retrieveByCredentials(['email' => 'admin@example.com', 'password' => 'password']);
        $this->assertInstanceOf(StaffUser::class, $user);
        $this->assertTrue($provider->validateCredentials($user, [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]));
        $this->assertSame('user-1', $user->id);
        $this->assertSame(['admin'], $user->roles);
        $this->assertSame('user-1', session(StaffUserProvider::SESSION_KEY)['user_id']);
    }

    public function test_validate_credentials_rejects_domain_failures(): void
    {
        $domain = new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                throw new ProviderFailed('forbidden');
            }
        };

        $provider = new StaffUserProvider(new DomainGateway(domain: $domain));
        $user = new StaffUser(id: '', name: '', email: 'admin@example.com', roles: []);
        $this->assertFalse($provider->validateCredentials($user, [
            'email' => 'admin@example.com',
            'password' => 'wrong',
        ]));
    }

    public function test_retrieve_by_id_reads_session_row(): void
    {
        session([StaffUserProvider::SESSION_KEY => [
            'user_id' => 'user-1',
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'roles' => ['admin'],
        ]]);

        $provider = new StaffUserProvider;
        $user = $provider->retrieveById('user-1');
        $this->assertInstanceOf(StaffUser::class, $user);
        $this->assertSame('admin@example.com', $user->email);
        $this->assertNull($provider->retrieveById('other'));
    }
}
