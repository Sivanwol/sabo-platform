<?php

namespace Tests\Feature;

use App\Grpc\GrpcWorker;
use App\Models\ContentPage;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\ConflictStale;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContentHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->app->forgetInstance('encrypter');

        foreach (['content_page_revisions', 'content_pages', 'model_has_roles', 'roles', 'users', 'activity_log'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('public_number')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->uuid('model_id');
        });
        Schema::create('activity_log', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableUuidMorphs('subject', 'subject');
            $table->string('event')->nullable();
            $table->nullableUuidMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->json('attribute_changes')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
        });
        Artisan::call('migrate', [
            '--path' => [
                'database/migrations/2026_10_23_000001_create_content_pages_table.php',
                'database/migrations/2026_10_23_000002_create_content_page_revisions_table.php',
                'database/migrations/2026_10_25_000001_add_restored_from_number_to_content_page_revisions.php',
            ],
            '--force' => true,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_staff_draft_publish_and_public_read(): void
    {
        $admin = $this->staff('admin');
        $created = $this->staffRpc('Create', ['title' => 'About us'], $admin, ['admin']);
        $this->assertSame('about-us', $created['slug']);
        $this->assertSame('draft', $created['status']);

        $this->assertTrue($this->guestRpc('GetPublishedBySlug', ['slug' => 'about-us']) === ['found' => false]);

        $saved = $this->staffRpc('SaveDraft', [
            'id' => $created['id'],
            'version' => $created['version'],
            'content' => ['content' => [
                ['type' => 'Title', 'props' => ['text' => 'Hello', 'level' => 'h1']],
                ['type' => 'RichText', 'props' => ['html' => '<p>Hi <script>alert(1)</script><strong>there</strong></p>']],
            ]],
            'show_in_footer' => true,
            'footer_label' => 'About',
        ], $admin, ['admin']);
        $this->assertSame(2, $saved['version']);

        $published = $this->staffRpc('Publish', ['id' => $created['id']], $admin, ['admin']);
        $this->assertSame('published', $published['status']);

        $page = $this->guestRpc('GetPublishedBySlug', ['slug' => 'about-us']);
        $this->assertTrue($page['found']);
        $this->assertSame('Hello', $page['content']['content'][0]['props']['text']);
        $this->assertStringNotContainsString('script', $page['content']['content'][1]['props']['html']);

        $this->assertSame([['label' => 'About', 'href' => '/about-us']], $this->guestRpc('ListFooterLinks')['links']);
        $this->assertStringContainsString('# About us', $this->guestRpc('GetMarkdown', ['slug' => 'about-us'])['markdown']);

        $this->staffRpc('Unpublish', ['id' => $created['id']], $admin, ['admin']);
        $this->assertFalse($this->guestRpc('GetPublishedBySlug', ['slug' => 'about-us'])['found']);
        $this->assertSame([], $this->guestRpc('ListFooterLinks')['links']);
        $this->assertDatabaseHas('activity_log', ['description' => 'content.page.published', 'causer_id' => $admin->id]);
    }

    public function test_list_get_revisions_restore_republish_and_delete(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Terms two', 'slug' => 'terms-two'], $admin, ['admin']);
        $blocks = fn (string $text): array => ['content' => [['type' => 'Title', 'props' => ['text' => $text, 'level' => 'h2']]]];
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => $blocks('One')], $admin, ['admin']);
        $this->staffRpc('Publish', ['id' => $page['id']], $admin, ['admin']);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => $blocks('Two')], $admin, ['admin']);

        $list = $this->staffRpc('List', ['search' => 'terms'], $admin, ['admin']);
        $this->assertSame(1, $list['total']);
        $this->assertTrue($list['data'][0]['has_unpublished_changes']);
        $this->assertArrayNotHasKey('draft_content', $list['data'][0]);

        $revisions = $this->staffRpc('ListRevisions', ['id' => $page['id']], $admin, ['admin'])['items'];
        $this->assertSame([3, 2, 1], array_column($revisions, 'number'));
        $first = $revisions[2];

        $restored = $this->staffRpc('RestoreRevision', ['page_id' => $page['id'], 'revision_id' => $first['id']], $admin, ['admin']);
        $this->assertSame('One', $restored['draft_content']['content'][0]['props']['text']);

        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => $blocks('Three')], $admin, ['admin']);
        $republished = $this->staffRpc('RepublishRevision', ['page_id' => $page['id'], 'revision_id' => $first['id']], $admin, ['admin']);
        $this->assertSame('published', $republished['status']);
        $this->assertSame('One', $this->guestRpc('GetPublishedBySlug', ['slug' => 'terms-two'])['content']['content'][0]['props']['text']);

        $this->assertTrue($this->staffRpc('Delete', ['id' => $page['id']], $admin, ['admin'])['deleted']);
        $this->assertSame(0, ContentPage::query()->count());
    }

    public function test_preview_token_reads_the_draft_and_rejects_garbage(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Secret'], $admin, ['admin']);

        $minted = $this->staffRpc('MintPreviewToken', ['id' => $page['id']], $admin, ['admin']);
        $preview = $this->guestRpc('GetPreview', ['token' => $minted['token']]);
        $this->assertTrue($preview['found']);
        $this->assertTrue($preview['preview']);
        $this->assertTrue($preview['seo']['noindex']);

        $this->assertFalse($this->guestRpc('GetPreview', ['token' => 'nope'])['found']);

        $this->travel(31)->minutes();
        $this->assertFalse($this->guestRpc('GetPreview', ['token' => $minted['token']])['found']);
    }

    public function test_validation_reserved_slug_and_stale_version(): void
    {
        $admin = $this->staff('admin');

        try {
            $this->staffRpc('Create', ['title' => 'Login', 'slug' => 'login'], $admin, ['admin']);
            $this->fail('reserved slug must be rejected');
        } catch (ValidationFailed $e) {
            $this->assertSame('slug', $e->errors[0]['field']);
        }

        $page = $this->staffRpc('Create', ['title' => 'Fresh'], $admin, ['admin']);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'version' => 1, 'title' => 'Fresh 2'], $admin, ['admin']);
        $this->expectException(ConflictStale::class);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'version' => 1, 'title' => 'Fresh 3'], $admin, ['admin']);
    }

    public function test_publish_rejects_empty_blocks(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Bare'], $admin, ['admin']);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => ['content' => [['type' => 'Title', 'props' => ['text' => '']]]]], $admin, ['admin']);

        $this->expectException(ValidationFailed::class);
        $this->staffRpc('Publish', ['id' => $page['id']], $admin, ['admin']);
    }

    public function test_operator_can_read_but_not_mutate(): void
    {
        $admin = $this->staff('admin');
        $operator = $this->staff('operator');
        $page = $this->staffRpc('Create', ['title' => 'Readable'], $admin, ['admin']);

        $this->assertSame('Readable', $this->staffRpc('Get', ['id' => $page['id']], $operator, ['operator'])['title']);
        $this->assertNotSame('', $this->staffRpc('MintPreviewToken', ['id' => $page['id']], $operator, ['operator'])['token']);
        try {
            $this->staffRpc('MintPreviewToken', ['id' => $page['id'], 'mode' => 'edit'], $operator, ['operator']);
            $this->fail('operator must not mint an edit token');
        } catch (Forbidden) {
            // expected
        }

        foreach ([
            ['Create', ['title' => 'Nope']],
            ['SaveDraft', ['id' => $page['id'], 'title' => 'Nope']],
            ['Publish', ['id' => $page['id']]],
            ['Unpublish', ['id' => $page['id']]],
            ['Delete', ['id' => $page['id']]],
        ] as [$rpc, $payload]) {
            try {
                $this->staffRpc($rpc, $payload, $operator, ['operator']);
                $this->fail("operator must not {$rpc}");
            } catch (Forbidden) {
                // expected
            }
        }
        $this->assertSame(1, ContentPage::query()->count());
    }

    public function test_edit_token_is_editable_and_view_token_is_not(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Live'], $admin, ['admin']);

        $edit = $this->guestRpc('GetPreview', ['token' => $this->mint($admin, $page['id'], 'edit')]);
        $this->assertTrue($edit['editable']);
        $this->assertSame(1, $edit['version']);

        $view = $this->guestRpc('GetPreview', ['token' => $this->mint($admin, $page['id'], 'view')]);
        $this->assertFalse($view['editable']);
    }

    public function test_save_draft_from_preview_saves_only_content(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Live', 'slug' => 'live'], $admin, ['admin']);
        $token = $this->mint($admin, $page['id'], 'edit');

        $saved = $this->guestRpc('SaveDraftFromPreview', [
            'token' => $token,
            'version' => 1,
            'revision_kind' => 'manual',
            'title' => 'Hijacked',
            'slug' => 'hijacked',
            'content' => $this->blocks('Edited'),
        ]);

        $this->assertSame(2, $saved['version']);
        $this->assertTrue($saved['editable']);
        $this->assertSame('Edited', $saved['content']['content'][0]['props']['text']);
        $row = ContentPage::query()->findOrFail($page['id']);
        $this->assertSame('Live', $row->title);
        $this->assertSame('live', $row->slug);
        $this->assertSame('manual', $row->revisions()->first()->kind->value);
        $this->assertDatabaseHas('activity_log', ['description' => 'content.page.draft_saved', 'causer_id' => $admin->id]);
        $this->assertStringContainsString('"source":"live"', (string) Activity::query()->latest('id')->value('properties'));
    }

    public function test_save_draft_from_preview_rejects_bad_tokens_and_actors(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Live'], $admin, ['admin']);
        $save = fn (string $token, int $version = 1) => $this->guestRpc('SaveDraftFromPreview', ['token' => $token, 'version' => $version, 'content' => $this->blocks('X')]);

        $this->assertDenied(PermissionDenied::class, fn () => $save($this->mint($admin, $page['id'], 'view')));
        $this->assertDenied(PermissionDenied::class, fn () => $save('garbage'));

        $this->assertDenied(ConflictStale::class, fn () => $save($this->mint($admin, $page['id'], 'edit'), 7));

        $demoted = $this->staff('admin');
        $this->staff('operator');
        $this->staff('advertiser_user');
        $token = $this->mint($demoted, $page['id'], 'edit');
        $demoted->syncRoles(['operator']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->assertDenied(Forbidden::class, fn () => $save($token));
        $this->assertFalse($this->guestRpc('GetPreview', ['token' => $token])['editable']);

        $demoted->syncRoles(['advertiser_user']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->assertDenied(PermissionDenied::class, fn () => $save($token));

        $fresh = $this->mint($admin, $page['id'], 'edit');
        $this->travel(121)->minutes();
        $this->assertDenied(PermissionDenied::class, fn () => $save($fresh));

        $this->assertSame(1, ContentPage::query()->findOrFail($page['id'])->version);
    }

    public function test_autosaves_keep_five_and_manual_saves_are_kept(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Busy'], $admin, ['admin']);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'revision_kind' => 'manual', 'content' => $this->blocks('M')], $admin, ['admin']);
        foreach (range(1, 8) as $i) {
            $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => $this->blocks("A{$i}")], $admin, ['admin']);
        }

        $kinds = array_count_values(array_column($this->staffRpc('ListRevisions', ['id' => $page['id']], $admin, ['admin'])['items'], 'kind'));
        $this->assertEquals(['manual' => 1, 'autosave' => 5], $kinds);

        $this->assertDenied(ValidationFailed::class, fn () => $this->staffRpc('SaveDraft', ['id' => $page['id'], 'revision_kind' => 'publish'], $admin, ['admin']));
    }

    public function test_restore_writes_a_restore_revision_pointing_at_the_source(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Back'], $admin, ['admin']);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => $this->blocks('One')], $admin, ['admin']);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => $this->blocks('Two')], $admin, ['admin']);
        $first = $this->staffRpc('ListRevisions', ['id' => $page['id']], $admin, ['admin'])['items'][1];

        $this->staffRpc('RestoreRevision', ['page_id' => $page['id'], 'revision_id' => $first['id']], $admin, ['admin']);

        $latest = $this->staffRpc('ListRevisions', ['id' => $page['id']], $admin, ['admin'])['items'][0];
        $this->assertSame('restore', $latest['kind']);
        $this->assertSame($first['number'], $latest['restored_from_number']);
        $this->assertSame('', $latest['note']);
        $this->assertSame('One', $latest['content']['content'][0]['props']['text']);
    }

    public function test_preview_lists_and_restores_revisions_through_the_token(): void
    {
        $admin = $this->staff('admin');
        $page = $this->staffRpc('Create', ['title' => 'Live hist'], $admin, ['admin']);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => $this->blocks('One')], $admin, ['admin']);
        $this->staffRpc('SaveDraft', ['id' => $page['id'], 'content' => $this->blocks('Two')], $admin, ['admin']);
        $edit = $this->mint($admin, $page['id'], 'edit');
        $view = $this->mint($admin, $page['id'], 'view');

        $listed = $this->guestRpc('ListRevisionsFromPreview', ['token' => $edit]);
        $this->assertTrue($listed['found']);
        $this->assertSame([2, 1], array_column($listed['items'], 'number'));
        $first = $listed['items'][1];
        $this->assertSame('One', $first['content']['content'][0]['props']['text']);

        $this->assertTrue($this->guestRpc('ListRevisionsFromPreview', ['token' => $view])['found']);
        $this->assertFalse($this->guestRpc('ListRevisionsFromPreview', ['token' => 'garbage'])['found']);

        $this->assertDenied(PermissionDenied::class, fn () => $this->guestRpc('RestoreRevisionFromPreview', [
            'token' => $view,
            'revision_id' => $first['id'],
        ]));

        $restored = $this->guestRpc('RestoreRevisionFromPreview', [
            'token' => $edit,
            'revision_id' => $first['id'],
        ]);
        $this->assertTrue($restored['editable']);
        $this->assertSame('One', $restored['content']['content'][0]['props']['text']);
        $latest = $this->staffRpc('ListRevisions', ['id' => $page['id']], $admin, ['admin'])['items'][0];
        $this->assertSame('restore', $latest['kind']);
        $this->assertSame($first['number'], $latest['restored_from_number']);
        $this->assertDatabaseHas('activity_log', ['description' => 'content.page.revision_restored', 'causer_id' => $admin->id]);
    }

    public function test_wrong_caller_is_rejected_both_ways(): void
    {
        $admin = $this->staff('admin');

        foreach ([
            ['StaffContentService', 'List', 'PLATFORM_API'],
            ['GuestContentService', 'GetPublishedBySlug', 'BACKOFFICE'],
            ['GuestContentService', 'GetPreview', 'BACKOFFICE'],
            ['GuestContentService', 'SaveDraftFromPreview', 'BACKOFFICE'],
            ['GuestContentService', 'ListRevisionsFromPreview', 'BACKOFFICE'],
            ['GuestContentService', 'RestoreRevisionFromPreview', 'BACKOFFICE'],
        ] as [$service, $rpc, $caller]) {
            try {
                (new GrpcWorker)->handle($service, $rpc, $caller, [], ['user_id' => (string) $admin->id, 'roles' => ['admin']]);
                $this->fail("{$caller} must not call {$service}.{$rpc}");
            } catch (PermissionDenied) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_staff_rpc_without_actor_is_rejected(): void
    {
        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('StaffContentService', 'List', 'BACKOFFICE', []);
    }

    private function mint(User $user, string $pageId, string $mode): string
    {
        $roles = $user->getRoleNames()->all();

        return $this->staffRpc('MintPreviewToken', ['id' => $pageId, 'mode' => $mode], $user, $roles)['token'];
    }

    /**
     * @return array<string, mixed>
     */
    private function blocks(string $text): array
    {
        return ['content' => [['type' => 'Title', 'props' => ['text' => $text, 'level' => 'h2']]]];
    }

    /**
     * @param  class-string<\Throwable>  $exception
     */
    private function assertDenied(string $exception, callable $call): void
    {
        try {
            $call();
            $this->fail("expected {$exception}");
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e);
        }
    }

    /**
     * @param  list<string>  $roles
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function staffRpc(string $rpc, array $payload, User $user, array $roles): array
    {
        return (new GrpcWorker)->handle('StaffContentService', $rpc, 'BACKOFFICE', $payload, ['user_id' => (string) $user->id, 'roles' => $roles]) ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function guestRpc(string $rpc, array $payload = []): array
    {
        return (new GrpcWorker)->handle('GuestContentService', $rpc, 'PLATFORM_API', $payload) ?? [];
    }

    private function staff(string $role): User
    {
        $user = User::query()->create([
            'name' => ucfirst($role),
            'email' => $role.'-'.uniqid('', true).'@example.com',
            'status' => 'active',
        ]);
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}
