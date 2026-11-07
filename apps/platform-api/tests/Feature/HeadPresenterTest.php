<?php

namespace Tests\Feature;

use App\Domain\Seo\HeadPresenter;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class HeadPresenterTest extends TestCase
{
    public function test_seo_route_returns_resolved_head_with_public_canonical(): void
    {
        config(['services.platform.url' => 'https://sabo.example']);

        $this->app->instance(DomainClient::class, new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return [
                    'key' => 'home',
                    'title' => 'דף הבית',
                    'description' => 'משלוחים',
                    'keywords' => 'sabo',
                    'canonical' => '',
                    'robots' => '',
                    'og_title' => 'OG בית',
                    'og_description' => 'OG תיאור',
                    'og_image' => 'https://cdn.example/og.jpg',
                    'twitter_card' => 'summary_large_image',
                    'og_type' => 'website',
                    'og_image_alt' => 'Sabo',
                    'schema_type' => 'none',
                    'faq' => [],
                    'site' => [
                        'site_name' => 'Sabo',
                        'site_description' => 'משלוחים',
                        'logo_file_id' => null,
                        'default_og_image' => null,
                        'twitter_handle' => '@sabo',
                        'contact_email' => 'hello@sabo.example',
                        'contact_phone' => '+972500000000',
                    ],
                ];
            }
        });

        $response = $this->getJson('/api/seo/pages/home');

        $response->assertOk();
        $response->assertJsonPath('data.title', 'דף הבית');
        $response->assertJsonPath('data.head.title', 'דף הבית | Sabo');
        $response->assertJsonPath('data.head.canonical', 'https://sabo.example/');
        $response->assertJsonPath('data.head.openGraph.site_name', 'Sabo');
        $response->assertJsonPath('data.head.openGraph.title', 'OG בית');
        $response->assertJsonPath('data.head.twitter.card', 'summary_large_image');
        $response->assertJsonPath('data.head.twitter.site', '@sabo');

        $schemas = $response->json('data.head.schemas');
        $this->assertIsArray($schemas);
        $types = array_column($schemas, '@type');
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
    }

    public function test_preview_head_is_hidden_from_robots(): void
    {
        config(['services.platform.url' => 'https://sabo.example']);

        $presenter = app(HeadPresenter::class);
        $head = $presenter->present(
            [
                'title' => 'טיוטה',
                'description' => 'טיוטה',
                'schema_type' => 'WebPage',
            ],
            ['site_name' => 'Sabo'],
            '/about',
            [
                ['name' => 'Sabo', 'url' => 'https://sabo.example/'],
                ['name' => 'טיוטה', 'url' => 'https://sabo.example/about'],
            ],
            preview: true,
        );

        $this->assertSame('none', $head['robots']);
        $types = array_column($head['schemas'] ?? [], '@type');
        $this->assertContains('BreadcrumbList', $types);
        $this->assertContains('WebPage', $types);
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
        $response->assertJsonPath('data.key', 'home');
        $response->assertJsonPath('data.title', '');
        $this->assertIsArray($response->json('data.head'));
    }
}
