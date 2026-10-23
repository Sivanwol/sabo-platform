<?php

namespace Tests\Feature;

use App\Filament\Resources\ContentPages\ContentPagesResource;
use App\Filament\Resources\ContentPages\Pages\CreateContentPage;
use App\Filament\Resources\ContentPages\Pages\EditContentPage;
use App\Filament\Resources\ContentPages\Pages\ListContentPages;
use App\Grpc\ContentWriteGateway;
use App\Grpc\DomainGateway;
use App\Grpc\PlatformApiGateway;
use App\Models\StaffUser;
use Livewire\Livewire;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class ContentPagesTest extends TestCase
{
    /** @var list<array{string, array<string, mixed>}> */
    private array $domainCalls = [];

    /** @var list<array<string, mixed>> */
    private array $platformCalls = [];

    private bool $stale = false;

    private string $status = 'draft';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app()->setLocale('he');
        $test = $this;
        $client = new class('domain:9001', $test) extends DomainClient
        {
            public function __construct(string $address, private readonly ContentPagesTest $test)
            {
                parent::__construct($address);
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return $this->test->domainReply($service, $rpc, $payload);
            }
        };

        $domain = new DomainGateway(domain: $client);
        $this->app->instance(DomainGateway::class, $domain);
        $this->app->instance(ContentWriteGateway::class, new ContentWriteGateway(
            $domain,
            new PlatformApiGateway(transport: function (string $service, string $rpc, array $payload): array {
                $this->platformCalls[] = [$rpc, $payload];

                return [];
            }),
        ));

        $this->actingAs(new StaffUser(id: 'user-1', name: 'מנהל', email: 'admin@example.com', roles: ['admin']));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function domainReply(string $service, string $rpc, array $payload): array
    {
        $this->assertSame('StaffContentService', $service);
        $this->domainCalls[] = [$rpc, $payload];

        $page = [
            'id' => '7',
            'title' => 'אודות',
            'slug' => 'about',
            'status' => $this->status,
            'version' => 3,
            'show_in_footer' => false,
            'footer_label' => '',
            'footer_order' => 0,
            'has_unpublished_changes' => true,
            'updated_at' => '2026-10-23T10:00:00+00:00',
            'draft_content' => ['root' => ['props' => []], 'content' => [['type' => 'Title', 'props' => ['text' => 'שלום', 'level' => 'h1']]], 'zones' => []],
            'draft_seo' => ['title' => 'אודות סאבו', 'description' => '', 'noindex' => false],
        ];

        return match ($rpc) {
            'List' => ['data' => [$page], 'total' => 1, 'per_page' => 25, 'current_page' => 1, 'last_page' => 1],
            'Get' => ($payload['id'] ?? '') === '999' ? throw new ProviderFailed('Sabo\Contracts\Exceptions\NotFound: missing') : $page,
            'Create' => [...$page, 'id' => '8', 'title' => (string) $payload['title']],
            'SaveDraft' => $this->stale
                ? throw new ProviderFailed('Sabo\Contracts\Exceptions\ConflictStale: stale')
                : [...$page, 'version' => (int) $payload['version'] + 1],
            'Publish' => $this->setStatus('published', $page),
            'Unpublish' => $this->setStatus('unpublished', $page),
            'RestoreRevision', 'RepublishRevision' => $page,
            'Delete' => ['deleted' => true],
            'ListRevisions' => ['items' => [
                ['id' => '12', 'number' => 2, 'kind' => 'publish', 'title' => 'אודות', 'slug' => 'about', 'content' => ['content' => [['type' => 'Title', 'props' => ['text' => 'ב']]]], 'seo' => ['title' => 'ב'], 'note' => '', 'created_at' => '2026-10-23T10:00:00+00:00'],
                ['id' => '11', 'number' => 1, 'kind' => 'autosave', 'title' => 'אודות', 'slug' => 'about', 'content' => ['content' => [['type' => 'Title', 'props' => ['text' => 'א']], ['type' => 'Cta', 'props' => []]]], 'seo' => ['title' => 'א'], 'note' => '', 'created_at' => '2026-10-23T09:00:00+00:00'],
            ]],
            'MintPreviewToken' => ['token' => 'tok123', 'expires_at' => '2026-10-23T10:30:00+00:00'],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array<string, mixed>
     */
    private function setStatus(string $status, array $page): array
    {
        $this->status = $status;

        return [...$page, 'status' => $status];
    }

    /**
     * @return list<string>
     */
    private function rpcs(): array
    {
        return array_column($this->domainCalls, 0);
    }

    public function test_resource_registers_list_create_and_edit_pages(): void
    {
        $this->assertSame(['index', 'create', 'edit'], array_keys(ContentPagesResource::getPages()));
        $this->assertSame('/admin/content-pages', '/'.ltrim(parse_url(ContentPagesResource::getUrl('index'), PHP_URL_PATH) ?: '', '/'));
        $this->assertSame('עמודי תוכן', ContentPagesResource::getNavigationLabel());
        $this->assertSame('תוכן', ContentPagesResource::getNavigationGroup());
    }

    public function test_list_shows_pages_from_the_domain(): void
    {
        Livewire::test(ListContentPages::class)
            ->assertCanSeeTableRecords(['7'])
            ->assertSee('אודות')
            ->assertSee('טיוטה');
    }

    public function test_create_makes_a_draft_and_purges_content(): void
    {
        Livewire::test(CreateContentPage::class)
            ->fillForm(['title' => 'חדש', 'slug' => ''])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(['Create'], $this->rpcs());
        $this->assertSame([['InvalidateTags', ['tags' => ['content']]]], $this->platformCalls);
    }

    public function test_editor_autosave_saves_the_body_with_the_loaded_version(): void
    {
        $content = ['root' => ['props' => []], 'content' => [], 'zones' => []];

        Livewire::test(EditContentPage::class, ['record' => '7'])
            ->assertSee('content-page-editor-root', false)
            ->call('saveEditor', $content)
            ->assertReturned(['ok' => true, 'version' => 4, 'message' => 'נשמר']);

        $save = collect($this->domainCalls)->firstWhere(0, 'SaveDraft')[1];
        $this->assertSame(['id' => '7', 'version' => 3, 'content' => $content], $save);
        $this->assertSame([['InvalidateTags', ['tags' => ['content']]]], $this->platformCalls);
    }

    public function test_editor_autosave_reports_a_stale_version_in_hebrew_and_does_not_purge(): void
    {
        $this->stale = true;

        Livewire::test(EditContentPage::class, ['record' => '7'])
            ->call('saveEditor', ['content' => []])
            ->assertReturned(fn (array $result): bool => $result['ok'] === false && str_contains($result['message'], 'עודכן על ידי משתמש אחר'));

        $this->assertSame([], $this->platformCalls);
    }

    public function test_publish_unpublish_and_delete_purge_content(): void
    {
        Livewire::test(EditContentPage::class, ['record' => '7'])
            ->callAction('publish')
            ->callAction('unpublish')
            ->callAction('delete');

        $this->assertSame(['Publish', 'Unpublish', 'Delete'], array_values(array_filter($this->rpcs(), fn (string $rpc): bool => in_array($rpc, ['Publish', 'Unpublish', 'Delete'], true))));
        $this->assertCount(3, $this->platformCalls);
    }

    public function test_preview_mints_a_token_and_points_at_the_platform(): void
    {
        config(['services.platform.url' => 'https://sabo.test/']);

        Livewire::test(EditContentPage::class, ['record' => '7'])
            ->call('previewUrl')
            ->assertReturned('https://sabo.test/preview/content/tok123');
    }

    public function test_revisions_panel_compares_restores_and_republishes(): void
    {
        $component = Livewire::test(EditContentPage::class, ['record' => '7'])
            ->assertSee('#2')
            ->set('compareLeftId', '11')
            ->set('compareRightId', '12')
            ->assertSee('שונה');

        $component->call('restoreRevision', '11')->assertDispatched('content-editor-reset');
        $component->call('republishRevision', '12')->assertDispatched('content-editor-reset');

        $restore = collect($this->domainCalls)->firstWhere(0, 'RestoreRevision')[1];
        $this->assertSame(['page_id' => '7', 'revision_id' => '11'], $restore);
        $this->assertContains('RepublishRevision', $this->rpcs());
        $this->assertCount(2, $this->platformCalls);
    }

    public function test_missing_page_resolves_to_null(): void
    {
        $this->assertNull(ContentPagesResource::resolveRecordRouteBinding('999'));
        $this->assertSame('7', ContentPagesResource::resolveRecordRouteBinding('7')?->getKey());
    }

    public function test_operators_cannot_create_or_edit(): void
    {
        $this->actingAs(new StaffUser(id: 'user-2', name: 'מפעיל', email: 'op@example.com', roles: ['operator']));

        $this->assertFalse(ContentPagesResource::canCreate());
        $this->assertFalse(ContentPagesResource::canEdit(null));
    }
}
