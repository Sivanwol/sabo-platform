<?php

namespace Tests\Unit;

use App\Domain\Marketing\MarketingPayloadPresenter;
use Tests\TestCase;

class MarketingPayloadPresenterTest extends TestCase
{
    public function test_price_block_computes_final_and_original_when_discounted(): void
    {
        $presenter = $this->app->make(MarketingPayloadPresenter::class);

        $presented = $presenter->present([
            'shared' => [
                'contact_email' => '',
                'contact_phone' => '',
                'carousel_interval_seconds' => 20,
                'courier_packages' => [
                    [
                        'title' => 'שליח מקצועי',
                        'subtitle' => '',
                        'featured' => true,
                        'badge_label' => '',
                        'features' => [],
                        'cta_label' => 'הרשמה',
                        'pricing' => [
                            'monthly' => [
                                'price_ils' => 150,
                                'period_label' => 'בחודש',
                                'price_note' => '',
                                'discount_percent' => null,
                            ],
                            'yearly' => [
                                'price_ils' => 250,
                                'period_label' => 'בחודש',
                                'price_note' => '',
                                'discount_percent' => 40,
                            ],
                        ],
                    ],
                ],
                'customer_packages' => [],
                'packages_section' => [
                    'heading' => '',
                    'subheading' => '',
                    'vat_note' => '',
                    'monthly_label' => '',
                    'yearly_label' => '',
                    'default_period' => 'monthly',
                ],
                'package_recommendation' => [
                    'label' => '',
                    'min_ils' => null,
                    'max_ils' => null,
                    'disclaimer' => '',
                ],
                'promo' => [
                    'enabled' => true,
                    'title' => 'מבצע השקה למצטרפים חדשים!',
                    'subtitle' => 'עד סוף החודש',
                    'period' => 'yearly',
                ],
                'recommendations' => [],
                'cities' => [],
                'deliveries' => ['active_count' => 0, 'cities' => [], 'locations' => [], 'items' => []],
                'couriers' => [],
                'filter_city_id' => '',
                'filter_q' => '',
            ],
            'faqs' => [],
        ]);

        $monthly = $presented['packages']['courier'][0]['pricing']['monthly'];
        $yearly = $presented['packages']['courier'][0]['pricing']['yearly'];

        $this->assertSame(150, $monthly['final_price_ils']);
        $this->assertNull($monthly['original_price_ils']);
        $this->assertSame(150, $yearly['final_price_ils']);
        $this->assertSame(250, $yearly['original_price_ils']);
        $this->assertSame(40, $yearly['discount_percent']);
        $this->assertTrue($presented['promo']['enabled']);
        $this->assertSame('yearly', $presented['promo']['period']);
    }
}
