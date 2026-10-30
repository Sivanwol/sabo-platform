<?php

namespace Tests\Unit;

use App\Support\MarketingHomeSettings;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MarketingHomeSettingsCustomerPackagesTest extends TestCase
{
    #[Test]
    public function empty_and_legacy_packages_need_figma_defaults(): void
    {
        $this->assertTrue(MarketingHomeSettings::needsFigmaCustomerPackages([]));
        $this->assertTrue(MarketingHomeSettings::needsFigmaCustomerPackages([
            [
                'title' => 'עסק בסיסי',
                'subtitle' => 'לעסקים',
                'cta_label' => 'התחל עכשיו',
                'pricing' => ['monthly' => ['price_ils' => 990]],
            ],
        ]));
        $this->assertFalse(MarketingHomeSettings::needsFigmaCustomerPackages(
            MarketingHomeSettings::figmaCustomerPackages(),
        ));
    }

    #[Test]
    public function figma_customer_packages_match_two_card_layout(): void
    {
        $packages = MarketingHomeSettings::figmaCustomerPackages();

        $this->assertCount(2, $packages);
        $this->assertTrue((bool) $packages[0]['featured']);
        $this->assertSame(349, $packages[0]['pricing']['monthly']['price_ils']);
        $this->assertNull($packages[1]['pricing']['monthly']['price_ils']);
        $this->assertCount(3, $packages[1]['features']);
    }
}
