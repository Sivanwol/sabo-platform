<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\ServiceCode;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class ContentApiTest extends TestCase
{
    /** @var list<string> */
    private array $calls = [];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->calls = [];
        $test = $this;
        $this->app->instance(DomainClient::class, new class($test) extends DomainClient
        {
            public function __construct(private readonly ContentApiTest $test)
            {
                parent::__construct('fake:1');
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                $this->test->record("{$service}.{$rpc}:{$caller}");
                $page = [
                    'found' => true,
                    'id' => '1',
                    'title' => 'About',
                    'slug' => 'about',
                    'content' => ['root' => ['props' => []], 'content' => [], 'zones' => []],
                    'seo' => ['title' => 'About', 'noindex' => false],
                    'published_at' => '2026-10-23T10:00:00+00:00',
                    'preview' => false,
                ];

                return match ("{$service}.{$rpc}") {
                    'GuestContentService.GetPublishedBySlug' => $payload['slug'] === 'about' ? $page : ['found' => false],
                    'GuestContentService.GetPreview' => $payload['token'] === 'good' ? [...$page, 'preview' => true, 'seo' => ['noindex' => true]] : ['found' => false],
                    'GuestContentService.GetMarkdown' => $payload['slug'] === 'about' ? ['found' => true, 'markdown' => "# About\n"] : ['found' => false],
                    'GuestContentService.ListFooterLinks' => ['links' => [['label' => 'About', 'href' => '/about']]],
                    default => [],
                };
            }
        });
    }

    public function record(string $call): void
    {
        $this->calls[] = $call;
    }

    public function test_page_envelope(): void
    {
        $response = $this->getJson('/api/content/pages/about', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonStructure(['status', 'service', 'data', 'errors']);
        $response->assertJsonPath('service', ServiceCode::GuestContentPageShow->value);
        $response->assertJsonPath('data.title', 'About');
        $response->assertJsonMissingPath('data.found');
    }

    public function test_missing_page_is_a_404_envelope_and_not_cached(): void
    {
        $response = $this->getJson('/api/content/pages/nope', ['X-Guard' => 'guest']);
        $response->assertNotFound();
        $response->assertJsonPath('service', ServiceCode::GuestContentPageShow->value);
        $response->assertJsonPath('errors.0.code', 'NOT_FOUND');

        $this->getJson('/api/content/pages/nope', ['X-Guard' => 'guest'])->assertNotFound();
        $this->assertSame(2, count(array_filter($this->calls, fn (string $c): bool => str_contains($c, 'GetPublishedBySlug'))));
    }

    public function test_published_page_is_cached_under_the_content_tag(): void
    {
        $this->getJson('/api/content/pages/about', ['X-Guard' => 'guest'])->assertOk();
        $this->getJson('/api/content/pages/about', ['X-Guard' => 'guest'])->assertOk();
        $this->assertSame(['GuestContentService.GetPublishedBySlug:PLATFORM_API'], $this->calls);

        Cache::tags(['content'])->flush();
        $this->getJson('/api/content/pages/about', ['X-Guard' => 'guest'])->assertOk();
        $this->assertCount(2, $this->calls);
    }

    public function test_footer_envelope(): void
    {
        $response = $this->getJson('/api/content/footer', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestFooter->value);
        $response->assertJsonPath('data.links.0.href', '/about');
    }

    public function test_markdown_envelope(): void
    {
        $response = $this->getJson('/api/content/pages/about/markdown', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestContentPageMarkdown->value);
        $response->assertJsonPath('data.markdown', "# About\n");

        $this->getJson('/api/content/pages/nope/markdown', ['X-Guard' => 'guest'])->assertNotFound();
    }

    public function test_preview_is_noindex_uncached_and_rejects_bad_tokens(): void
    {
        $response = $this->getJson('/api/content/preview/good', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestContentPagePreview->value);
        $response->assertJsonPath('data.preview', true);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $this->getJson('/api/content/preview/good', ['X-Guard' => 'guest'])->assertOk();
        $this->assertCount(2, $this->calls);

        $this->getJson('/api/content/preview/bad', ['X-Guard' => 'guest'])->assertNotFound();
    }
}
