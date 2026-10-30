<?php

namespace Tests\Feature;

use App\Filament\Pages\MarketingSettings;
use App\Grpc\DomainGateway;
use App\Grpc\MarketingWriteGateway;
use App\Grpc\PlatformApiGateway;
use App\Models\StaffUser;
use Livewire\Livewire;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class MarketingSettingsTest extends TestCase
{
    /** @var list<array{string, array<string, mixed>}> */
    private array $domainCalls = [];

    /**
     * @var array<string, mixed>
     */
    private array $settings = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app()->setLocale('he');

        $this->settings = [
            'carousel_interval_seconds' => 20,
            'courier_packages' => [
                [
                    'title' => 'שליח מקצועי',
                    'subtitle' => '',
                    'featured' => true,
                    'badge_label' => 'הכי מקיף',
                    'features' => ['גישה לסטטיסטיקות', 'עד 50 הצעות'],
                    'cta_label' => 'שדרוג',
                    'details_label' => 'לפירוט המלא',
                    'details_url' => 'https://example.com/details',
                    'pricing' => [
                        'monthly' => [
                            'price_ils' => 250,
                            'period_label' => 'בחודש',
                            'price_note' => '',
                            'discount_percent' => null,
                        ],
                        'yearly' => [
                            'price_ils' => 1500,
                            'period_label' => 'בשנה',
                            'price_note' => '',
                            'discount_percent' => null,
                        ],
                    ],
                ],
            ],
            'customer_packages' => [],
            'packages_section' => [
                'heading' => 'כמה זה עולה?',
                'subheading' => 'הכל גלוי מראש',
                'vat_note' => 'המחיר אינו כולל מע״מ',
                'monthly_label' => 'חודשי',
                'yearly_label' => 'שנתי',
                'default_period' => 'monthly',
            ],
            'package_recommendation' => [
                'label' => '',
                'min_ils' => null,
                'max_ils' => null,
                'disclaimer' => '',
            ],
            'promo' => [
                'enabled' => false,
                'title' => '',
                'subtitle' => '',
                'period' => 'both',
            ],
        ];

        $test = $this;
        $client = new class('domain:9001', $test) extends DomainClient
        {
            public function __construct(string $address, private readonly MarketingSettingsTest $test)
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
            new PlatformApiGateway(transport: fn (): array => ['removed' => 1]),
        ));

        $this->actingAs(new StaffUser(id: 'user-1', name: 'מנהל', email: 'admin@example.com', roles: ['admin']));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function domainReply(string $service, string $rpc, array $payload): array
    {
        $this->assertSame('MarketingService', $service);
        $this->domainCalls[] = [$rpc, $payload];

        if ($rpc === 'GetHomeSettings') {
            return $this->settings;
        }

        if ($rpc === 'UpsertHomeSettings') {
            $this->settings = array_replace_recursive($this->settings, $payload);

            return $this->settings;
        }

        return [];
    }

    public function test_save_keeps_package_features_and_details_link(): void
    {
        $page = Livewire::test(MarketingSettings::class);

        $this->assertContains('GetHomeSettings', array_column($this->domainCalls, 0));

        $page->fillForm([
            'courier_packages' => [
                [
                    'title' => 'שליח מקצועי',
                    'subtitle' => '',
                    'featured' => true,
                    'badge_label' => 'הכי מקיף',
                    'features' => ['גישה לסטטיסטיקות', 'עד 50 הצעות'],
                    'cta_label' => 'שדרוג',
                    'details_label' => 'לפירוט המלא',
                    'details_url' => 'https://example.com/details',
                    'pricing' => [
                        'monthly' => [
                            'price_ils' => 250,
                            'period_label' => 'בחודש',
                            'price_note' => '',
                            'discount_percent' => null,
                        ],
                        'yearly' => [
                            'price_ils' => 1500,
                            'period_label' => 'בשנה',
                            'price_note' => '',
                            'discount_percent' => null,
                        ],
                    ],
                ],
            ],
        ])->call('save')->assertNotified('נשמר');

        $upsert = collect($this->domainCalls)->first(fn (array $call): bool => $call[0] === 'UpsertHomeSettings');
        $this->assertNotNull($upsert);
        $package = array_values($upsert[1]['courier_packages'] ?? [])[0] ?? null;
        $this->assertIsArray($package);
        $this->assertSame(['גישה לסטטיסטיקות', 'עד 50 הצעות'], $package['features'] ?? null);
        $this->assertSame('לפירוט המלא', $package['details_label'] ?? null);
        $this->assertSame('https://example.com/details', $package['details_url'] ?? null);
    }
}
