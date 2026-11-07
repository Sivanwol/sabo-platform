<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ConflictStale;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\ServiceCode;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class ContentApiTest extends TestCase
{
    /** @var list<string> */
    private array $calls = [];

    /** @var array<string, mixed> */
    public array $lastPayload = [];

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
                $this->test->lastPayload = $payload;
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
                    'GuestContentService.SaveDraftFromPreview' => match ($payload['token']) {
                        'edit' => $payload['version'] === 3 ? [...$page, 'preview' => true, 'version' => 4, 'editable' => true] : throw new ConflictStale,
                        default => throw new PermissionDenied,
                    },
                    'GuestContentService.ListRevisionsFromPreview' => $payload['token'] === 'good'
                        ? ['found' => true, 'items' => [['id' => '9', 'number' => 2, 'kind' => 'manual', 'content' => $page['content'], 'restored_from_number' => 0, 'created_at' => '2026-10-23T10:00:00+00:00', 'note' => '', 'title' => 'About', 'slug' => 'about']]]
                        : ['found' => false],
                    'GuestContentService.RestoreRevisionFromPreview' => match ($payload['token']) {
                        'edit' => [...$page, 'preview' => true, 'version' => 5, 'editable' => true],
                        default => throw new PermissionDenied,
                    },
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

    public function test_static_placeholder_slug_is_404_without_domain_call(): void
    {
        $response = $this->getJson('/api/content/pages/__placeholder__', ['X-Guard' => 'guest']);
        $response->assertNotFound();
        $response->assertJsonPath('service', ServiceCode::GuestContentPageShow->value);
        $response->assertJsonPath('errors.0.code', 'NOT_FOUND');
        $this->assertSame([], $this->calls);
    }

    public function test_published_page_is_cached_under_the_content_tag(): void
    {
        $this->getJson('/api/content/pages/about', ['X-Guard' => 'guest'])->assertOk();
        $this->getJson('/api/content/pages/about', ['X-Guard' => 'guest'])->assertOk();
        // Page body is content-tagged; site head defaults are seo-tagged and load once.
        $this->assertSame([
            'GuestContentService.GetPublishedBySlug:PLATFORM_API',
            'SeoService.GetPage:PLATFORM_API',
        ], $this->calls);

        Cache::tags(['content'])->flush();
        $this->getJson('/api/content/pages/about', ['X-Guard' => 'guest'])->assertOk();
        $this->assertSame([
            'GuestContentService.GetPublishedBySlug:PLATFORM_API',
            'SeoService.GetPage:PLATFORM_API',
            'GuestContentService.GetPublishedBySlug:PLATFORM_API',
        ], $this->calls);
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
        // Each preview: GetPreview + one seo site-head fetch (cached after the first).
        $this->assertCount(3, $this->calls);

        $this->getJson('/api/content/preview/bad', ['X-Guard' => 'guest'])->assertNotFound();
    }

    public function test_save_preview_draft_forwards_to_domain_and_is_noindex(): void
    {
        $body = ['version' => 3, 'content' => ['root' => ['props' => []], 'content' => []], 'revision_kind' => 'manual'];
        $response = $this->putJson('/api/content/preview/edit/draft', $body, ['X-Guard' => 'guest']);

        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestContentPagePreviewSave->value);
        $response->assertJsonPath('data.version', 4);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame(['GuestContentService.SaveDraftFromPreview:PLATFORM_API'], $this->calls);
        $this->assertSame('manual', $this->lastPayload['revision_kind']);
        $this->assertSame('edit', $this->lastPayload['token']);
    }

    public function test_save_preview_draft_defaults_to_autosave(): void
    {
        $this->putJson('/api/content/preview/edit/draft', ['version' => 3, 'content' => ['root' => []]], ['X-Guard' => 'guest'])->assertOk();
        $this->assertSame('autosave', $this->lastPayload['revision_kind']);
    }

    public function test_save_preview_draft_validates_the_body_before_calling_the_domain(): void
    {
        $this->putJson('/api/content/preview/edit/draft', ['version' => 0, 'content' => []], ['X-Guard' => 'guest'])->assertUnprocessable();
        $this->putJson('/api/content/preview/edit/draft', ['version' => 3], ['X-Guard' => 'guest'])->assertUnprocessable();
        $this->putJson('/api/content/preview/edit/draft', ['version' => 3, 'content' => [], 'revision_kind' => 'publish'], ['X-Guard' => 'guest'])->assertUnprocessable();
        $this->assertSame([], $this->calls);
    }

    public function test_save_preview_draft_maps_stale_and_view_tokens(): void
    {
        $this->putJson('/api/content/preview/edit/draft', ['version' => 2, 'content' => []], ['X-Guard' => 'guest'])
            ->assertStatus(409)
            ->assertJsonPath('errors.0.code', 'CONFLICT_STALE');
        $this->putJson('/api/content/preview/view/draft', ['version' => 3, 'content' => []], ['X-Guard' => 'guest'])
            ->assertForbidden();
    }

    public function test_save_preview_draft_is_rate_limited_per_token(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->putJson('/api/content/preview/edit/draft', ['version' => 3, 'content' => []], ['X-Guard' => 'guest'])->assertOk();
        }
        $this->putJson('/api/content/preview/edit/draft', ['version' => 3, 'content' => []], ['X-Guard' => 'guest'])->assertStatus(429);
        $this->putJson('/api/content/preview/other/draft', ['version' => 3, 'content' => []], ['X-Guard' => 'guest'])->assertForbidden();
    }

    public function test_preview_revisions_are_noindex_uncached_and_reject_bad_tokens(): void
    {
        $response = $this->getJson('/api/content/preview/good/revisions', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestContentPagePreviewRevisions->value);
        $response->assertJsonPath('data.items.0.id', '9');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $this->getJson('/api/content/preview/good/revisions', ['X-Guard' => 'guest'])->assertOk();
        $this->assertCount(2, array_filter($this->calls, fn (string $c): bool => str_contains($c, 'ListRevisionsFromPreview')));

        $this->getJson('/api/content/preview/bad/revisions', ['X-Guard' => 'guest'])->assertNotFound();
    }

    public function test_restore_preview_revision_forwards_to_domain(): void
    {
        $response = $this->postJson('/api/content/preview/edit/revisions/9/restore', [], ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestContentPagePreviewRestore->value);
        $response->assertJsonPath('data.version', 5);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertSame(['GuestContentService.RestoreRevisionFromPreview:PLATFORM_API'], $this->calls);
        $this->assertSame('edit', $this->lastPayload['token']);
        $this->assertSame('9', $this->lastPayload['revision_id']);

        $this->postJson('/api/content/preview/view/revisions/9/restore', [], ['X-Guard' => 'guest'])->assertForbidden();
    }
}
