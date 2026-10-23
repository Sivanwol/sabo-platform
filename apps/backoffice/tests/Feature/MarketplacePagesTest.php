<?php

namespace Tests\Feature;

use App\Filament\Pages\AdPricing\AdMarketplaceSettings;
use App\Filament\Pages\AdPricing\CityCreditPrices;
use App\Filament\Pages\Marketplace\Categories;
use App\Filament\Pages\Marketplace\Cities;
use App\Filament\Pages\Marketplace\FulfillmentExports;
use App\Filament\Pages\Marketplace\PublishedAds;
use App\Grpc\DomainGateway;
use App\Grpc\MarketplaceWriteGateway;
use App\Grpc\PlatformApiGateway;
use App\Grpc\StaffWriteGateway;
use App\Models\StaffUser;
use Livewire\Livewire;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class MarketplacePagesTest extends TestCase
{
    /** @var list<array{string, string, array<string, mixed>}> */
    private array $domainCalls = [];

    /** @var list<array{string, string, array<string, mixed>}> */
    private array $platformCalls = [];

    private ?string $domainError = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app()->setLocale('he');
        $test = $this;
        $client = new class('domain:9001', $test) extends DomainClient
        {
            public function __construct(string $address, private readonly MarketplacePagesTest $test)
            {
                parent::__construct($address);
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return $this->test->domainReply($service, $rpc, $payload);
            }
        };

        $domain = new DomainGateway(domain: $client);
        $platform = new PlatformApiGateway(transport: function (string $service, string $rpc, array $payload): array {
            $this->platformCalls[] = [$service, $rpc, $payload];

            return $rpc === 'SignFileUrl' ? ['url' => 'https://files.test/signed'] : [];
        });
        $this->app->instance(DomainGateway::class, $domain);
        $this->app->instance(StaffWriteGateway::class, new StaffWriteGateway($domain, $platform));
        $this->app->instance(MarketplaceWriteGateway::class, new MarketplaceWriteGateway($domain, $platform));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function domainReply(string $service, string $rpc, array $payload): array
    {
        $payload = json_decode((string) json_encode($payload), true);
        $this->domainCalls[] = [$service, $rpc, $payload];
        if ($this->domainError !== null && $rpc !== 'List') {
            throw new ProviderFailed($this->domainError);
        }

        if ($service === 'StaffMarketplaceService') {
            return match ($rpc) {
                'GetSettings' => ['values' => ['lifetime_days' => 3, 'max_extensions' => 2, 'extend_warn_hours' => 2, 'applicant_initial_visible' => 10, 'applicant_max_viewable' => 50, 'applicant_window_days' => 3, 'buy_more_applicant_count' => 5, 'buy_more_applicant_credits' => 20, 'buy_more_window_days_count' => 3, 'buy_more_window_days_credits' => 15, 'credit_to_ils_rate' => 1, 'vat_percent' => 18, 'default_city_credits' => 10, 'extra_destination_credits' => 10, 'extra_pickup_credits' => 10, 'included_deliveries' => 4, 'extra_delivery_package_count' => 5, 'extra_delivery_package_credits' => 20]],
                'SaveSettings' => ['values' => $payload['values']],
                'SimulatePricing' => ['total' => 25, 'total_ils' => 25.0, 'components' => ['pickup_cities' => 10, 'dropoff_cities' => 15]],
                'AuthorizeExportDownload' => ['file_id' => 'file-1', 'filename' => 'a.csv'],
                default => ['id' => (string) ($payload['id'] ?? ''), 'status' => 'suspended', 'weight' => 1, 'body' => ''],
            };
        }

        $rows = match ($payload['resource'] ?? '') {
            'cities' => [['id' => '7', 'name' => 'חיפה', 'slug' => 'haifa', 'status' => 'active']],
            'published_ads' => [['id' => 'ad-1', 'public_number' => 123456789, 'title' => 'משלוח פיצות', 'status' => 'active', 'payment_status' => 'paid', 'weight' => 1, 'is_internal' => false, 'city_name' => 'חיפה', 'advertiser_name' => 'פיצה']],
            'fulfillment_exports' => [['id' => '4', 'filename' => 'leads.csv', 'status' => 'generated']],
            'city_credit_prices' => [['id' => '2', 'city_id' => 7, 'city_name' => 'חיפה', 'pickup_credits' => 7, 'dropoff_credits' => 9]],
            default => [],
        };

        return match ($rpc) {
            'List' => ['data' => $rows, 'total' => count($rows), 'per_page' => 25, 'current_page' => 1, 'last_page' => 1],
            'Save' => ['data' => ['id' => '7'] + (array) ($payload['data'] ?? [])],
            'Delete' => ['deleted' => true],
            default => [],
        };
    }

    private function as(string $role): void
    {
        $this->actingAs(new StaffUser(id: 'user-1', name: $role, email: $role.'@example.com', roles: [$role]));
    }

    public function test_tables_list_domain_rows_in_hebrew(): void
    {
        $this->as('admin');

        Livewire::test(Cities::class)->assertSee('חיפה');
        $this->assertSame('ערים', Cities::getNavigationLabel());
        $this->assertSame('מודעות', PublishedAds::getNavigationGroup());
        $this->assertSame('תמחור מודעות', CityCreditPrices::getNavigationGroup());
        Livewire::test(PublishedAds::class)->assertSee('משלוח פיצות')->assertSee('פיצה');
        Livewire::test(CityCreditPrices::class)->assertSee('חיפה')->assertSee('7');
        $this->assertSame('StaffResourceService', $this->domainCalls[0][0]);
    }

    public function test_admin_creates_and_edits_with_cache_invalidation(): void
    {
        $this->as('admin');

        Livewire::test(Categories::class)
            ->callTableAction('create', data: ['name' => 'מסעדות', 'slug' => 'restaurants', 'icon_key' => 'utensils', 'color_key' => 'emerald', 'sort_order' => 1, 'is_active' => true])
            ->assertHasNoTableActionErrors();
        Livewire::test(Cities::class)
            ->callTableAction('edit', '7', ['name' => 'חיפה והקריות', 'status' => 'active'])
            ->assertHasNoTableActionErrors();

        $saves = array_values(array_filter($this->domainCalls, fn (array $call): bool => $call[1] === 'Save'));
        $this->assertSame('categories', $saves[0][2]['resource']);
        $this->assertSame('', $saves[0][2]['id']);
        $this->assertSame('cities', $saves[1][2]['resource']);
        $this->assertSame('7', $saves[1][2]['id']);
        $this->assertSame([['CacheService', 'InvalidateTags', ['tags' => ['ads']]], ['CacheService', 'InvalidateTags', ['tags' => ['cities']]]], $this->platformCalls);
    }

    public function test_operator_sees_no_write_actions(): void
    {
        $this->as('operator');

        Livewire::test(Cities::class)
            ->assertSee('חיפה')
            ->assertTableActionDoesNotExist('create')
            ->assertTableActionDoesNotExist('edit')
            ->assertTableActionDoesNotExist('delete');
        Livewire::test(PublishedAds::class)
            ->assertTableActionDoesNotExist('suspend')
            ->assertTableActionDoesNotExist('remove');
        $this->assertSame([], $this->platformCalls);
    }

    public function test_domain_denial_shows_hebrew_message_and_skips_invalidation(): void
    {
        $this->as('admin');
        $this->domainError = 'Sabo\Contracts\Exceptions\Forbidden: forbidden';

        Livewire::test(Cities::class)
            ->callTableAction('delete', '7')
            ->assertNotified('אין הרשאה לבצע את הפעולה.');

        $this->assertSame([], $this->platformCalls);
    }

    public function test_admin_moderates_an_ad_through_the_custom_rpc(): void
    {
        $this->as('admin');

        Livewire::test(PublishedAds::class)
            ->callTableAction('suspend', 'ad-1', ['reason' => 'ספאם'])
            ->assertNotified(__('admin.messages.ad_suspended'));
        Livewire::test(PublishedAds::class)->callTableAction('improve_text', 'ad-1');

        $calls = array_values(array_filter($this->domainCalls, fn (array $call): bool => $call[0] === 'StaffMarketplaceService'));
        $this->assertSame(['ModerateAd', 'ImproveAdText'], array_column($calls, 1));
        $this->assertSame(['id' => 'ad-1', 'action' => 'suspend', 'reason' => 'ספאם'], $calls[0][2]);
        $this->assertSame([['CacheService', 'InvalidateTags', ['tags' => ['ads']]], ['CacheService', 'InvalidateTags', ['tags' => ['ads']]]], $this->platformCalls);
    }

    public function test_export_download_asks_domain_then_platform_api_to_sign(): void
    {
        $this->as('operator');

        Livewire::test(FulfillmentExports::class)
            ->assertSee('leads.csv')
            ->callTableAction('download', '4')
            ->assertHasNoTableActionErrors();

        $this->assertContains(['StaffMarketplaceService', 'AuthorizeExportDownload', ['id' => '4']], $this->domainCalls);
        $this->assertSame([['FileUrlService', 'SignFileUrl', ['file_id' => 'file-1']]], $this->platformCalls);
    }

    public function test_settings_page_saves_and_simulates_for_admin(): void
    {
        $this->as('admin');

        $page = Livewire::test(AdMarketplaceSettings::class)
            ->assertFormSet(['lifetime_days' => 3, 'vat_percent' => 18])
            ->fillForm(['lifetime_days' => 5, 'simulation_kind' => 'single_delivery'])
            ->call('save')
            ->assertNotified(__('admin.pages.marketplace_settings.saved'));

        $save = collect($this->domainCalls)->firstWhere(1, 'SaveSettings');
        $this->assertSame(5, $save[2]['values']['lifetime_days']);
        $this->assertArrayNotHasKey('simulation_kind', $save[2]['values']);
        $this->assertSame([['CacheService', 'InvalidateTags', ['tags' => ['ads']]]], $this->platformCalls);

        $page->call('simulate')->assertSee('25');
    }

    public function test_settings_save_is_denied_for_operator_before_any_call(): void
    {
        $this->as('operator');

        Livewire::test(AdMarketplaceSettings::class)
            ->call('save')
            ->assertNotified('אין הרשאה לבצע את הפעולה.');

        $this->assertNotContains('SaveSettings', array_column($this->domainCalls, 1));
        $this->assertSame([], $this->platformCalls);
    }
}
