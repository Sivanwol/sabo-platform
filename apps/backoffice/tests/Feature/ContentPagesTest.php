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
                ['id' => '16', 'number' => 6, 'kind' => 'restore', 'restored_from_number' => 3, 'created_at' => '2026-10-23T14:00:00+00:00', 'note' => ''],
                ['id' => '15', 'number' => 5, 'kind' => 'publish', 'created_at' => '2026-10-23T13:00:00+00:00', 'note' => ''],
                ['id' => '14', 'number' => 4, 'kind' => 'manual', 'created_at' => '2026-10-23T12:00:00+00:00', 'note' => ''],
                ['id' => '13', 'number' => 3, 'kind' => 'autosave', 'created_at' => '2026-10-23T11:00:00+00:00', 'note' => ''],
                ['id' => '12', 'number' => 2, 'kind' => 'autosave', 'created_at' => '2026-10-23T10:00:00+00:00', 'note' => ''],
                ['id' => '11', 'number' => 1, 'kind' => 'autosave', 'created_at' => '2026-10-23T09:00:00+00:00', 'note' => ''],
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
            ->assertReturned(fn (array $result): bool => $result['ok'] === true
                && $result['version'] === 4
                && str_starts_with((string) $result['message'], 'נשמר ב-'));

        $save = collect($this->domainCalls)->firstWhere(0, 'SaveDraft')[1];
        $this->assertSame(['id' => '7', 'version' => 3, 'content' => $content, 'revision_kind' => 'autosave'], $save);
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

    public function test_preview_mints_a_view_token_and_live_edit_mints_an_edit_token(): void
    {
        config(['services.platform.url' => 'https://sabo.test/']);

        $page = Livewire::test(EditContentPage::class, ['record' => '7']);
        $page->call('previewUrl')->assertReturned('https://sabo.test/preview/content/tok123');
        $page->call('liveEditUrl')->assertReturned('https://sabo.test/preview/content/tok123');
        $page->assertActionVisible('liveEdit')->callAction('liveEdit');

        $modes = array_column(array_column(array_filter($this->domainCalls, fn (array $call): bool => $call[0] === 'MintPreviewToken'), 1), 'mode');
        $this->assertSame(['view', 'edit', 'edit'], $modes);
    }

    public function test_published_page_exposes_public_slug_url_without_editor_chrome(): void
    {
        config(['services.platform.url' => 'https://sabo.test/']);
        $this->status = 'published';

        $page = Livewire::test(EditContentPage::class, ['record' => '7']);
        $page->call('publicUrl')->assertReturned('https://sabo.test/about');
        $page->assertActionVisible('viewPublic');
    }

    public function test_draft_page_hides_public_slug_action(): void
    {
        config(['services.platform.url' => 'https://sabo.test/']);
        $this->status = 'draft';

        Livewire::test(EditContentPage::class, ['record' => '7'])->assertActionHidden('viewPublic');
    }

    public function test_operators_do_not_get_the_live_edit_action(): void
    {
        $this->actingAs(new StaffUser(id: 'user-2', name: 'מפעיל', email: 'op@example.com', roles: ['operator']));

        Livewire::test(ListContentPages::class)->assertTableActionHidden('liveEdit', '7');
    }

    public function test_history_shows_hebrew_badges_current_row_and_collapses_older_autosaves(): void
    {
        $page = Livewire::test(EditContentPage::class, ['record' => '7'])
            ->assertSeeInOrder(['#6', 'שוחזר מגרסה #3', 'נוכחית', '#5', 'פורסם', '#4', 'שמירה ידנית', '#3', 'שמירה אוטומטית'])
            ->assertSee('עוד 2 שמירות אוטומטיות')
            ->assertSee('תיווצר גרסה חדשה עם התוכן של גרסה #5. שום גרסה לא תימחק.')
            ->assertSee('שחזור כגרסה חדשה')
            ->assertSee('פרסום מחדש')
            ->assertDontSee('compare-left', false)
            ->assertDontSee('השוואת גרסאות');

        $this->assertSame(5, substr_count($page->html(), 'wire:click="restoreRevision('), 'every row except the current one can be restored');
    }

    public function test_restore_and_republish_reload_the_editor(): void
    {
        $component = Livewire::test(EditContentPage::class, ['record' => '7']);

        $component->call('restoreRevision', '11')->assertDispatched('content-editor-reset');
        $component->call('republishRevision', '15')->assertDispatched('content-editor-reset');

        $restore = collect($this->domainCalls)->firstWhere(0, 'RestoreRevision')[1];
        $this->assertSame(['page_id' => '7', 'revision_id' => '11'], $restore);
        $this->assertContains('RepublishRevision', $this->rpcs());
        $this->assertCount(2, $this->platformCalls);
    }

    public function test_editor_save_passes_the_revision_kind_and_conflict_reloads_the_draft(): void
    {
        $content = ['root' => ['props' => []], 'content' => [], 'zones' => []];

        Livewire::test(EditContentPage::class, ['record' => '7'])->call('saveEditor', $content, 'manual');
        $this->assertSame('manual', collect($this->domainCalls)->firstWhere(0, 'SaveDraft')[1]['revision_kind']);

        $this->stale = true;
        Livewire::test(EditContentPage::class, ['record' => '7'])
            ->call('saveEditor', $content)
            ->assertReturned(fn (array $result): bool => $result['ok'] === false && $result['conflict'] === true)
            ->assertDispatched('content-editor-reset');
    }

    public function test_seo_panel_previews_live_and_saves_settings_explicitly(): void
    {
        Livewire::test(EditContentPage::class, ['record' => '7'])
            ->assertSee('תוצאת גוגל')
            ->assertSee('שמירת הגדרות')
            ->fillForm(['draft_seo' => ['title' => 'כותרת חדשה', 'description' => 'תיאור חדש', 'noindex' => false]])
            ->assertSee('כותרת חדשה')
            ->assertSee('10 / 60')
            ->call('save')
            ->assertHasNoFormErrors();

        $save = collect($this->domainCalls)->firstWhere(0, 'SaveDraft')[1];
        $this->assertSame('כותרת חדשה', $save['seo']['title']);
        $this->assertSame('manual', $save['revision_kind']);
    }

    public function test_publish_saves_pending_editor_changes_first(): void
    {
        $content = ['root' => ['props' => []], 'content' => [], 'zones' => []];

        Livewire::test(EditContentPage::class, ['record' => '7'])
            ->set('pendingContent', $content)
            ->callAction('publish')
            ->assertSet('pendingContent', null)
            ->assertDispatched('content-editor-saved');

        $writes = array_values(array_filter($this->rpcs(), fn (string $rpc): bool => in_array($rpc, ['SaveDraft', 'Publish'], true)));
        $this->assertSame(['SaveDraft', 'Publish'], $writes);
        $save = collect($this->domainCalls)->firstWhere(0, 'SaveDraft')[1];
        $this->assertSame(['id' => '7', 'version' => 3, 'content' => $content, 'revision_kind' => 'manual'], $save);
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
