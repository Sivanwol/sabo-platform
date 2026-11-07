<?php

namespace Tests\Feature;

use App\Filament\Pages\MarketingSettings;
use App\Filament\Pages\SeoPages;
use App\Grpc\DomainGateway;
use App\Grpc\MarketingWriteGateway;
use App\Grpc\PlatformApiGateway;
use App\Models\StaffUser;
use Livewire\Livewire;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Generated\PageKey;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class SeoPagesTest extends TestCase
{
    /** @var list<array{string, string}> */
    private array $calls = [];

    private bool $stale = false;

    protected function setUp(): void
    {
        parent::setUp();

        $test = $this;
        $client = new class('domain:9001', $test) extends DomainClient
        {
            public function __construct(string $address, private readonly SeoPagesTest $test)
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
        $this->app->instance(MarketingWriteGateway::class, new MarketingWriteGateway(
            $domain,
            new PlatformApiGateway(transport: function (string $service, string $rpc): array {
                $this->calls[] = [$service, $rpc];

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
        if ($rpc === 'UpsertPage') {
            $this->calls[] = [$service, $rpc];
            if ($this->stale) {
                throw new ProviderFailed('Sabo\Contracts\Exceptions\ConflictStale: stale');
            }

            return $payload;
        }

        return ['key' => $payload['key'] ?? '', 'title' => 'כותרת '.($payload['key'] ?? ''), 'version' => 3];
    }

    public function test_list_shows_every_page_key(): void
    {
        $keys = collect(PageKey::cases())
            ->reject(fn (PageKey $page): bool => $page === PageKey::Unspecified)
            ->map(fn (PageKey $page): string => DomainGateway::seoKey($page))
            ->all();

        $this->assertCount(10, $keys);
        $this->assertContains('register.shaliach', $keys);
        $this->assertContains('login', $keys);

        Livewire::test(SeoPages::class)
            ->assertCanSeeTableRecords($keys)
            ->assertSee('הצהרת נגישות');
    }

    public function test_every_page_key_has_a_hebrew_label_without_latin(): void
    {
        foreach (PageKey::cases() as $page) {
            if ($page === PageKey::Unspecified) {
                continue;
            }
            $label = SeoPages::LABELS[DomainGateway::seoKey($page)] ?? null;
            $this->assertNotNull($label, $page->name);
            $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $label);
        }
    }

    public function test_save_upserts_with_version_then_invalidates(): void
    {
        Livewire::test(SeoPages::class)
            ->callTableAction('edit', 'home', ['title' => 'חדש'])
            ->assertHasNoTableActionErrors();

        $this->assertSame([['SeoService', 'UpsertPage'], ['CacheService', 'InvalidateTags']], $this->calls);
    }

    public function test_stale_version_shows_hebrew_message_and_skips_invalidation(): void
    {
        $this->stale = true;

        Livewire::test(SeoPages::class)
            ->callTableAction('edit', 'home', ['title' => 'חדש'])
            ->assertNotified('העמוד עודכן על ידי משתמש אחר');

        // GrpcClient retries ProviderFailed, so UpsertPage may repeat; the purge must never run.
        $this->assertNotContains(['CacheService', 'InvalidateTags'], $this->calls);
    }

    public function test_package_repeaters_label_rows_by_title_with_hebrew_fallback(): void
    {
        $this->assertSame('חבילת זהב', MarketingSettings::packageItemLabel(['title' => 'חבילת זהב']));
        $this->assertSame('חבילה חדשה', MarketingSettings::packageItemLabel(['title' => '']));
        $this->assertSame('חבילה חדשה', MarketingSettings::packageItemLabel([]));
    }
}
