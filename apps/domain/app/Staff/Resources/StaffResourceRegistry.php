<?php

namespace App\Staff\Resources;

use Sabo\Contracts\Exceptions\NotFound;

/**
 * Resource name to definition. Add a class here to expose a table to staff.
 */
final class StaffResourceRegistry
{
    /** @var array<string, class-string<StaffResource>> */
    private const RESOURCES = [
        'activities' => ActivitiesResource::class,
        'cities' => CitiesResource::class,
        'categories' => CategoriesResource::class,
        'ad_types' => AdTypesResource::class,
        'cargo_types' => CargoTypesResource::class,
        'vehicle_addons' => VehicleAddonsResource::class,
        'ad_pricing_rules' => AdPricingRulesResource::class,
        'city_credit_prices' => CityCreditPricesResource::class,
        'published_ads' => PublishedAdsResource::class,
        'advertiser_profiles' => AdvertiserProfilesResource::class,
        'courier_profiles' => CourierProfilesResource::class,
        'applicant_leads' => ApplicantLeadsResource::class,
        'fulfillment_exports' => FulfillmentExportsResource::class,
        'mail_delivery_events' => MailDeliveryEventsResource::class,
        'monthly_credit_overrides' => MonthlyCreditOverridesResource::class,
        'user_moderation_events' => UserModerationEventsResource::class,
        'users' => UsersResource::class,
        'vehicle_duplicate_reports' => VehicleDuplicateReportsResource::class,
        'credit_packages' => CreditPackagesResource::class,
        'credit_coupons' => CreditCouponsResource::class,
        'credit_coupon_recipients' => CreditCouponRecipientsResource::class,
        'credit_wallets' => CreditWalletsResource::class,
        'credit_ledger_entries' => CreditLedgerEntriesResource::class,
        'payment_orders' => PaymentOrdersResource::class,
        'payment_intents' => PaymentIntentsResource::class,
        'refund_requests' => RefundRequestsResource::class,
        'dynamic_forms' => DynamicFormsResource::class,
        'dynamic_form_submissions' => DynamicFormSubmissionsResource::class,
    ];

    public function get(string $name): StaffResource
    {
        $class = self::RESOURCES[$name] ?? throw new NotFound;

        return new $class;
    }
}
