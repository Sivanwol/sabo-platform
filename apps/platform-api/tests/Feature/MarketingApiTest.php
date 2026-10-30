<?php

namespace Tests\Feature;

use Sabo\Contracts\DomainClient;
use Sabo\Contracts\ServiceCode;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class MarketingApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(DomainClient::class, new class extends DomainClient
        {
            public function __construct()
            {
                parent::__construct('fake:1');
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                if ($service === 'MarketingService' && $rpc === 'GetHomePayload') {
                    return [
                        'shared' => [
                            'contact_email' => 'hello@example.com',
                            'contact_phone' => '',
                            'carousel_interval_seconds' => 20,
                            'courier_packages' => [],
                            'customer_packages' => [],
                            'packages_section' => ['heading' => '', 'subheading' => '', 'vat_note' => '', 'monthly_label' => '', 'yearly_label' => '', 'default_period' => 'monthly'],
                            'package_recommendation' => ['label' => '', 'min_ils' => null, 'max_ils' => null, 'disclaimer' => ''],
                            'promo' => ['enabled' => false, 'title' => '', 'subtitle' => '', 'period' => 'yearly'],
                            'recommendations' => [],
                            'cities' => [],
                            'deliveries' => ['active_count' => 0, 'cities' => [], 'locations' => [], 'items' => []],
                            'couriers' => [],
                            'filter_city_id' => '',
                            'filter_q' => '',
                        ],
                        'faqs' => [],
                    ];
                }
                if ($service === 'MarketingService' && $rpc === 'GetCourierPayload') {
                    return [
                        'shared' => [
                            'contact_email' => '',
                            'contact_phone' => '',
                            'carousel_interval_seconds' => 20,
                            'courier_packages' => [],
                            'customer_packages' => [],
                            'packages_section' => ['heading' => '', 'subheading' => '', 'vat_note' => '', 'monthly_label' => '', 'yearly_label' => '', 'default_period' => 'monthly'],
                            'package_recommendation' => ['label' => '', 'min_ils' => null, 'max_ils' => null, 'disclaimer' => ''],
                            'promo' => ['enabled' => false, 'title' => '', 'subtitle' => '', 'period' => 'yearly'],
                            'recommendations' => [],
                            'cities' => [],
                            'deliveries' => [
                                'active_count' => 2,
                                'cities' => [],
                                'locations' => [],
                                'items' => [
                                    [
                                        'id' => '01a11111-1111-7111-8111-111111111111',
                                        'public_number' => '300001',
                                        'title' => 'A',
                                        'city' => 'חיפה',
                                        'pickup' => '',
                                        'destination' => '',
                                        'compensation_amount_minor' => 1000,
                                        'compensation_currency' => 'ILS',
                                        'weight_kg' => 1,
                                    ],
                                    [
                                        'id' => '01a22222-2222-7222-8222-222222222222',
                                        'public_number' => '300002',
                                        'title' => 'B',
                                        'city' => 'תל אביב',
                                        'pickup' => '',
                                        'destination' => '',
                                        'compensation_amount_minor' => 2000,
                                        'compensation_currency' => 'ILS',
                                        'weight_kg' => 2,
                                    ],
                                ],
                            ],
                            'couriers' => [],
                            'filter_city_id' => '',
                            'filter_q' => '',
                        ],
                        'faqs' => [],
                        'faq_highlights' => [],
                    ];
                }
                if ($service === 'MarketingService' && $rpc === 'GetAdvertiserPayload') {
                    return [
                        'shared' => [
                            'contact_email' => '',
                            'contact_phone' => '',
                            'carousel_interval_seconds' => 20,
                            'courier_packages' => [],
                            'customer_packages' => [],
                            'packages_section' => ['heading' => '', 'subheading' => '', 'vat_note' => '', 'monthly_label' => '', 'yearly_label' => '', 'default_period' => 'monthly'],
                            'package_recommendation' => ['label' => '', 'min_ils' => null, 'max_ils' => null, 'disclaimer' => ''],
                            'promo' => ['enabled' => false, 'title' => '', 'subtitle' => '', 'period' => 'yearly'],
                            'recommendations' => [],
                            'cities' => [['id' => 1, 'name' => 'תל אביב']],
                            'deliveries' => ['active_count' => 0, 'cities' => [], 'locations' => [], 'items' => []],
                            'couriers' => [],
                            'filter_city_id' => '',
                            'filter_q' => '',
                        ],
                        'faqs' => [],
                        'faq_highlights' => [],
                    ];
                }
                if ($service === 'MarketingService' && $rpc === 'ListDeliveries') {
                    return ['active_count' => 0, 'cities' => [], 'locations' => [], 'items' => []];
                }

                return [];
            }
        });
    }

    public function test_marketing_home_envelope(): void
    {
        $response = $this->getJson('/api/marketing/home', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestMarketingHomeShow->value);
        $response->assertJsonStructure(['status', 'service', 'data', 'errors']);
    }

    public function test_marketing_couriers_envelope(): void
    {
        $response = $this->getJson('/api/marketing/couriers', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestMarketingCourierShow->value);
        $response->assertJsonPath('data.deliveries.items.0.id', '01a11111-1111-7111-8111-111111111111');
        $response->assertJsonPath('data.deliveries.items.1.id', '01a22222-2222-7222-8222-222222222222');
        $response->assertJsonPath('data.how_it_works.steps.0.key', 'register');
        $response->assertJsonPath('data.how_it_works.steps.1.key', 'offers');
        $response->assertJsonPath('data.how_it_works.steps.2.key', 'earn');
        $response->assertJsonPath('data.how_it_works.steps.0.cta_label', 'הרשמה כשליח');
        $response->assertJsonPath('data.how_it_works.steps.0.card_title', 'נרשמים כשליחים');
        $response->assertJsonPath('data.how_it_works.steps.1.offer_label', 'הצעה שלי');
        $response->assertJsonPath('data.how_it_works.steps.1.take_label', 'לקיחת פרסום');
        $response->assertJsonPath('data.how_it_works.steps.1.send_offer_label', 'שליחת ההצעה שלי');
        $response->assertJsonPath('data.how_it_works.steps.1.ads.0.when_date', 'היום');
        $response->assertJsonPath('data.how_it_works.steps.1.ads.0.when_time', '16:00');
        $response->assertJsonPath('data.how_it_works.steps.1.ads.0.is_urgent', true);
        $response->assertJsonPath('data.how_it_works.steps.1.ads.0.price_ils', 50);
        $response->assertJsonPath('data.how_it_works.steps.1.ads.2.route_note', 'אזור המרכז | 12 חבילות');
        $response->assertJsonPath('data.how_it_works.steps.1.ads.2.price_ils', 320);
        $response->assertJsonPath('data.ad_preview.offers.0.name', 'אורי מזרחי');
        $response->assertJsonPath('data.ad_preview.offers.3.price', '55');
        $response->assertJsonPath('data.work_dashboard.stats.0.key', 'rating');
        $response->assertJsonPath('data.work_dashboard.available_job.amount', '190');
        $response->assertJsonPath('data.work_dashboard.upcoming_jobs.0.badge', 'red');
        $response->assertJsonPath('data.work_dashboard.monthly_chart.points.0.month_key', 'aug');
        $response->assertJsonPath('data.faq_highlights.0.question', 'הפרטים שלי מוצגים פומבית?');
        $response->assertJsonPath('data.faqs.0.id', -1);
        $response->assertJsonPath('data.faqs.5.id', -6);
    }

    public function test_marketing_home_has_no_courier_page_mocks(): void
    {
        $response = $this->getJson('/api/marketing/home', ['X-Guard' => 'guest']);
        $response->assertOk();
        $data = $response->json('data');
        $this->assertArrayNotHasKey('how_it_works', $data);
        $this->assertArrayNotHasKey('ad_preview', $data);
        $this->assertArrayNotHasKey('work_dashboard', $data);
    }

    public function test_marketing_advertiser_envelope(): void
    {
        $response = $this->getJson('/api/marketing/advertiser', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestMarketingAdvertiserShow->value);
        $response->assertJsonPath('data.how_it_works.steps.0.key', 'register');
        $response->assertJsonPath('data.how_it_works.steps.0.card_title', 'מפרסמים משלוח');
        $response->assertJsonPath('data.how_it_works.steps.0.options.0.label', 'בודד');
        $response->assertJsonMissingPath('data.how_it_works.steps.0.options.0.image_url');
        $response->assertJsonPath('data.how_it_works.steps.1.offer_courier_ids.0', 'adv-courier-uri');
        $response->assertJsonPath('data.how_it_works.steps.2.chosen_courier_id', 'adv-courier-yaakov');
        $response->assertJsonPath(
            'data.couriers_pool.0.photo_url',
            '/images/marketing/figma/courier-uri.jpg',
        );
        $response->assertJsonPath(
            'data.vehicle_types.0.icon_url',
            '/images/marketing/ad-icon-bike.svg',
        );
        $response->assertJsonPath('data.ad_preview.offers.0.courier_id', 'adv-courier-uri');
        $response->assertJsonPath('data.ad_preview.offers.3.lowest_price', true);
        $response->assertJsonPath('data.couriers_pool.0.id', 'adv-courier-uri');
        $response->assertJsonPath('data.vehicle_types.0.id', 'bicycle');
        $response->assertJsonCount(18, 'data.vehicle_types');
        $response->assertJsonPath('data.work_dashboard.stats.0.key', 'rating');
        $response->assertJsonPath('data.faq_highlights.0.question', 'הפרטים שלי מוצגים פומבית?');
        $response->assertJsonPath('data.faqs.0.id', -1);
        $response->assertJsonPath('data.faqs.5.id', -6);
    }

    public function test_marketing_deliveries_envelope(): void
    {
        $response = $this->getJson('/api/marketing/deliveries', ['X-Guard' => 'guest']);
        $response->assertOk();
        $response->assertJsonPath('service', ServiceCode::GuestMarketingDeliveriesList->value);
    }
}
