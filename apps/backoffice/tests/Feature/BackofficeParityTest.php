<?php

namespace Tests\Feature;

use App\Filament\Pages\AdPricing\AdMarketplaceSettings;
use App\Filament\Pages\AdPricing\AdPricingRules;
use App\Filament\Pages\AdPricing\CityCreditPrices;
use App\Filament\Pages\AdPricing\VehicleAddons;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\MarketingSettings;
use App\Filament\Pages\Marketplace\AdTypes;
use App\Filament\Pages\Marketplace\AdvertiserProfiles;
use App\Filament\Pages\Marketplace\ApplicantLeads;
use App\Filament\Pages\Marketplace\CargoTypes;
use App\Filament\Pages\Marketplace\Categories;
use App\Filament\Pages\Marketplace\Cities;
use App\Filament\Pages\Marketplace\CourierProfiles;
use App\Filament\Pages\Marketplace\FulfillmentExports;
use App\Filament\Pages\Marketplace\PublishedAds;
use App\Filament\Pages\SeoPages;
use App\Filament\Pages\Settings\CreditAutomationSettings;
use App\Filament\Pages\Settings\GeneralSettings;
use App\Filament\Pages\Settings\MaintenanceSettings;
use App\Filament\Pages\Settings\PhoneMfaSettings;
use App\Filament\Pages\Settings\SmsTemplateSettings;
use App\Filament\Pages\Settings\SocialLoginSettings;
use App\Filament\Resources\Activities\ActivitiesResource;
use App\Filament\Resources\ContentPages\ContentPagesResource;
use App\Filament\Resources\CreditCouponRecipients\CreditCouponRecipientsResource;
use App\Filament\Resources\CreditCoupons\CreditCouponsResource;
use App\Filament\Resources\CreditLedgerEntries\CreditLedgerEntriesResource;
use App\Filament\Resources\CreditPackages\CreditPackagesResource;
use App\Filament\Resources\CreditWallets\CreditWalletsResource;
use App\Filament\Resources\DynamicForms\DynamicFormsResource;
use App\Filament\Resources\DynamicFormSubmissions\DynamicFormSubmissionsResource;
use App\Filament\Resources\MailDeliveryEvents\MailDeliveryEventsResource;
use App\Filament\Resources\MarketingFaqs\MarketingFaqsResource;
use App\Filament\Resources\MarketingRecommendations\MarketingRecommendationsResource;
use App\Filament\Resources\MonthlyCreditOverrides\MonthlyCreditOverridesResource;
use App\Filament\Resources\PaymentIntents\PaymentIntentsResource;
use App\Filament\Resources\PaymentOrders\PaymentOrdersResource;
use App\Filament\Resources\RefundRequests\RefundRequestsResource;
use App\Filament\Resources\UserModerationEvents\UserModerationEventsResource;
use App\Filament\Resources\Users\UsersResource;
use App\Filament\Resources\VehicleDuplicateReports\VehicleDuplicateReportsResource;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Tests\TestCase;

/**
 * Every old board resource/page name must map to a registered Filament class with an index route.
 */
class BackofficeParityTest extends TestCase
{
    /**
     * @return array<string, class-string>
     */
    private function expectedMap(): array
    {
        return [
            'Dashboard' => Dashboard::class,
            'Users' => UsersResource::class,
            'UserModerationEvents' => UserModerationEventsResource::class,
            'Activities' => ActivitiesResource::class,
            'MailDeliveryEvents' => MailDeliveryEventsResource::class,
            'VehicleDuplicateReports' => VehicleDuplicateReportsResource::class,
            'MonthlyCreditOverrides' => MonthlyCreditOverridesResource::class,
            'GeneralSettings' => GeneralSettings::class,
            'CreditAutomationSettings' => CreditAutomationSettings::class,
            'MaintenanceSettings' => MaintenanceSettings::class,
            'SocialLoginSettings' => SocialLoginSettings::class,
            'PhoneMfaSettings' => PhoneMfaSettings::class,
            'SmsTemplateSettings' => SmsTemplateSettings::class,
            'AdMarketplaceSettings' => AdMarketplaceSettings::class,
            'AdPricingRules' => AdPricingRules::class,
            'CityCreditPrices' => CityCreditPrices::class,
            'VehicleAddons' => VehicleAddons::class,
            'PublishedAds' => PublishedAds::class,
            'Cities' => Cities::class,
            'Categories' => Categories::class,
            'AdTypes' => AdTypes::class,
            'CargoTypes' => CargoTypes::class,
            'AdvertiserProfiles' => AdvertiserProfiles::class,
            'CourierProfiles' => CourierProfiles::class,
            'ApplicantLeads' => ApplicantLeads::class,
            'FulfillmentExports' => FulfillmentExports::class,
            'CreditPackages' => CreditPackagesResource::class,
            'CreditCoupons' => CreditCouponsResource::class,
            'CreditCouponRecipients' => CreditCouponRecipientsResource::class,
            'CreditWallets' => CreditWalletsResource::class,
            'CreditLedgerEntries' => CreditLedgerEntriesResource::class,
            'PaymentOrders' => PaymentOrdersResource::class,
            'PaymentIntents' => PaymentIntentsResource::class,
            'RefundRequests' => RefundRequestsResource::class,
            'DynamicForms' => DynamicFormsResource::class,
            'DynamicFormSubmissions' => DynamicFormSubmissionsResource::class,
            'MarketingFaqs' => MarketingFaqsResource::class,
            'MarketingRecommendations' => MarketingRecommendationsResource::class,
            'MarketingSettings' => MarketingSettings::class,
            'ContentPages' => ContentPagesResource::class,
            'SeoPages' => SeoPages::class,
        ];
    }

    public function test_every_old_screen_maps_to_a_registered_filament_class(): void
    {
        $panel = Filament::getPanel('admin');
        $registered = [
            ...$panel->getResources(),
            ...$panel->getPages(),
        ];

        foreach ($this->expectedMap() as $oldName => $class) {
            $this->assertContains(
                $class,
                $registered,
                "Old screen {$oldName} must register {$class} on the admin panel",
            );

            if (is_subclass_of($class, Resource::class)) {
                $pages = $class::getPages();
                $this->assertNotSame([], $pages, "{$oldName} resource must expose pages (not an empty stub)");
                $this->assertTrue(
                    isset($pages['index']) || isset($pages['list']),
                    "{$oldName} resource must have an index/list page",
                );
            }

            if (is_subclass_of($class, Page::class)) {
                $this->assertNotSame('', (string) $class::getRoutePath($panel));
            }
        }
    }
}
