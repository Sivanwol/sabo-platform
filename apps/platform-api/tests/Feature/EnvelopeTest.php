<?php

namespace Tests\Feature;

use Sabo\Contracts\DomainClient;
use Tests\TestCase;

class EnvelopeTest extends TestCase
{
    public function test_seo_route_uses_the_shared_envelope(): void
    {
        $this->app->instance(DomainClient::class, new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload): array
            {
                return ['key' => $payload['key'] ?? '', 'title' => 'Sabo', 'description' => ''];
            }
        });

        $response = $this->getJson('/api/seo/pages/home');

        $response->assertOk();
        $response->assertJsonPath('status', true);
        $response->assertJsonPath('service', 1001);
        $response->assertJsonPath('data.key', 'home');
        $response->assertJsonPath('errors', []);
    }
}
