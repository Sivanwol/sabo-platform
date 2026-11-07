<?php

namespace Tests\Feature;

use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class EnvelopeTest extends TestCase
{
    public function test_seo_route_uses_the_shared_envelope(): void
    {
        $this->app->instance(DomainClient::class, new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return ['key' => $payload['key'] ?? '', 'title' => 'Sabo', 'description' => ''];
            }
        });

        $response = $this->getJson('/api/seo/pages/home');

        $response->assertOk();
        $response->assertJsonPath('status', true);
        $response->assertJsonPath('service', 1001);
        $response->assertJsonPath('data.key', 'home');
        $response->assertJsonPath('data.title', 'Sabo');
        $this->assertIsArray($response->json('data.head'));
        $response->assertJsonPath('errors', []);
    }

    public function test_seo_route_falls_back_when_domain_provider_fails(): void
    {
        $this->app->instance(DomainClient::class, new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                throw new ProviderFailed('relation "seo_pages" does not exist');
            }
        });

        $response = $this->getJson('/api/seo/pages/home');

        $response->assertOk();
        $response->assertJsonPath('status', true);
        $response->assertJsonPath('service', 1001);
        $response->assertJsonPath('data.key', 'home');
        $response->assertJsonPath('data.title', '');
        $response->assertJsonPath('data.description', '');
        $this->assertIsArray($response->json('data.head'));
        $response->assertJsonPath('errors', []);
    }
}
