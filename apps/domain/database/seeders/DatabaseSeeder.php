<?php

namespace Database\Seeders;

use App\Enums\AdTypeKind;
use App\Enums\VehicleType;
use App\Models\AdPricingRule;
use App\Models\AdType;
use App\Models\AdvertiserProfile;
use App\Models\ApplicationSetting;
use App\Models\CargoType;
use App\Models\Category;
use App\Models\City;
use App\Models\CourierProfile;
use App\Models\CourierVehicle;
use App\Models\CreditCoupon;
use App\Models\CreditPackage;
use App\Models\MarketplaceVehicleType;
use App\Models\User;
use App\Support\AdMarketplaceSettings;
use App\Support\CityImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);
        $this->call(MarketingHomeSeeder::class);
        $this->call(SeoPagesSeeder::class);
        $this->seedCreditAndPricingDefaults();

        $israelCitiesPath = env(
            'ISRAEL_CITIES_CSV',
            database_path('seeders/data/israel-cities.csv'),
        );

        if (is_file($israelCitiesPath)) {
            app(CityImporter::class)->import($israelCitiesPath);
        }

        $demoEmailDomain = $this->demoEmailDomain();

        $admin = User::query()->updateOrCreate(
            ['email' => "admin@{$demoEmailDomain}"],
            [
                'name' => 'מנהל מערכת',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $superAdminRole = Role::findByName('super_admin', 'web');
        $existingSuperAdminId = DB::table('model_has_roles')
            ->where('role_id', $superAdminRole->id)
            ->where('model_type', User::class)
            ->value('model_id');

        if ($existingSuperAdminId === null || $existingSuperAdminId === $admin->id) {
            $admin->syncRoles(['super_admin']);
        } else {
            $admin->syncRoles(['admin']);
        }

        $operator = User::query()->updateOrCreate([
            'email' => "operator@{$demoEmailDomain}",
        ], [
            'name' => 'מפעיל מערכת',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $operator->assignRole('operator');

        $city = City::query()->firstOrCreate(
            ['national_code' => '5000'],
            ['name' => 'תל אביב - יפו', 'slug' => 'tel-aviv-yafo', 'status' => 'active'],
        );

        $category = Category::query()->firstOrCreate(
            ['slug' => 'restaurants'],
            [
                'name' => 'מסעדות',
                'icon_key' => 'utensils',
                'color_key' => 'emerald',
                'is_active' => true,
                'sort_order' => 10,
            ],
        );

        $businessUser = User::query()->updateOrCreate([
            'email' => "business@{$demoEmailDomain}",
        ], [
            'name' => 'בעל עסק לדוגמה',
            'password' => Hash::make(Str::password()),
            'email_verified_at' => now(),
            'account_type' => 'advertiser',
            'public_number' => '1234560',
        ]);
        $businessUser->assignRole('advertiser_user');

        $advertiserProfile = AdvertiserProfile::query()->updateOrCreate(
            ['user_id' => $businessUser->id],
            [
                'city_id' => $city->id,
                'category_id' => $category->id,
                'advertiser_type' => 'business',
                'display_name' => 'עסק לדוגמה',
                'street' => 'הרצל',
                'building_number' => '10',
            ],
        );

        $courierUser = User::query()->updateOrCreate([
            'email' => "courier@{$demoEmailDomain}",
        ], [
            'name' => 'שליח לדוגמה',
            'password' => Hash::make(Str::password()),
            'email_verified_at' => now(),
            'account_type' => 'delivery',
        ]);
        $courierUser->assignRole('delivery_user');

        $courierProfile = CourierProfile::query()->updateOrCreate(
            ['user_id' => $courierUser->id],
            [
                'city_id' => $city->id,
                'vehicle_type' => VehicleType::BicycleScooter->value,
                'license_types' => ['none'],
                'board_preferences' => ['sort' => 'newest'],
                'bio' => 'זמין למשלוחים באזור המרכז.',
            ],
        );

        $courierProfile->cities()->syncWithoutDetaching([$city->id]);
        CourierVehicle::query()->updateOrCreate(
            [
                'courier_profile_id' => $courierProfile->id,
                'vehicle_type' => VehicleType::BicycleScooter->value,
            ],
            [
                'vehicle_accessories' => [],
                'vehicle_addons' => [],
                'vehicle_test_valid' => null,
                'insurance_valid' => null,
            ],
        );

        // Factories need fakerphp/faker (require-dev). Skip demo factory seeds
        // on production images built with composer --no-dev.
        if (class_exists(\Faker\Generator::class)) {
            $this->call(DemoPublishedAdSeeder::class);
            $this->call(FulfillmentExportSeeder::class);
        }
    }

    private function demoEmailDomain(): string
    {
        $override = trim((string) env('SEED_EMAIL_DOMAIN', ''));

        if ($override !== '' && filter_var($override, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return $override;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($host) || $host === '' || in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true)) {
            return 'example.com';
        }

        return $host;
    }

    private function seedCreditAndPricingDefaults(): void
    {
        ApplicationSetting::query()->updateOrCreate(
            ['key' => 'credits.monthly_free_amount'],
            ['value' => ['credits' => 120]],
        );

        ApplicationSetting::query()->updateOrCreate(
            ['key' => 'credits.free_grant'],
            ['value' => [
                'enabled' => true,
                'credits' => 120,
                'frequency' => 'monthly',
                'exclude_payment_problems' => true,
            ]],
        );

        ApplicationSetting::query()->updateOrCreate(
            ['key' => 'onboarding.pending_cleanup'],
            ['value' => [
                'enabled' => true,
                'older_than_days' => 14,
                'frequency' => 'weekly',
            ]],
        );

        ApplicationSetting::query()->updateOrCreate(
            ['key' => AdMarketplaceSettings::KEY],
            ['value' => (new AdMarketplaceSettings)->values()],
        );

        ApplicationSetting::query()->updateOrCreate(
            ['key' => 'ad_pricing.defaults'],
            ['value' => [
                'pickup_credits' => 10,
                'dropoff_credits' => 10,
                'live_day_credits' => 5,
                'delivery_count_credits' => 1,
                'pickup_count_credits' => 0,
                'dropoff_count_credits' => 0,
            ]],
        );

        foreach ([
            ['default-pickup-location', 'ברירת מחדל לאיסוף', 'location', 10],
            ['default-dropoff-location', 'ברירת מחדל למסירה', 'location', 10],
            ['default-live-day', 'מחיר ליום פרסום', 'live_days', 5],
            ['default-delivery-count', 'קרדיטים לכל מסירה נדרשת', 'delivery_count', 1],
        ] as [$key, $label, $component, $credits]) {
            AdPricingRule::query()->updateOrCreate(
                ['key' => $key],
                [
                    'label' => $label,
                    'component' => $component,
                    'credits' => $credits,
                    'is_active' => true,
                    'metadata' => ['default' => true],
                ],
            );
        }

        foreach ([20, 50, 100, 200, 500] as $index => $credits) {
            CreditPackage::query()->updateOrCreate(
                ['credits' => $credits],
                [
                    'name' => "{$credits} קרדיטים",
                    'amount_minor' => $credits * 100,
                    'currency' => 'ILS',
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        CreditCoupon::query()->updateOrCreate(
            ['code' => 'SABO-START'],
            [
                'name' => 'מענק חינמי ידני',
                'credits' => 50,
                'is_active' => true,
                'max_redemptions' => null,
                'max_redemptions_per_advertiser' => 1,
                'starts_at' => null,
                'expires_at' => now()->addYear(),
                'metadata' => ['seeded' => true],
            ],
        );

        $adTypes = [
            ['single-delivery', 'משלוח בודד', AdTypeKind::SingleDelivery],
            ['delivery-list', 'רשימת משלוחים', AdTypeKind::DeliveryList],
            ['pickup-list', 'רשימת איסופים', AdTypeKind::PickupList],
            ['courier-hourly', 'שליח לפי שעה', AdTypeKind::CourierHourly],
            ['courier-per-delivery', 'שליח לפי משלוח', AdTypeKind::CourierPerDelivery],
        ];

        foreach ($adTypes as $index => [$slug, $name, $kind]) {
            AdType::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'kind' => $kind->value,
                    'is_active' => true,
                    'is_public' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $cargoTypes = [
            'מסמכים',
            'חבילה קטנה',
            'חבילה בינונית',
            'חבילה גדולה',
            'מזון מוכן',
            'קניות',
            'פרחים ומתנות',
            'ציוד אלקטרוני עדין',
            'ביגוד וטקסטיל',
            'מוצרי פארם',
            'אחר',
        ];

        foreach ($cargoTypes as $index => $name) {
            CargoType::query()->updateOrCreate(
                ['slug' => Str::slug($name) ?: 'cargo-'.$index],
                [
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $vehicleCredits = [
            VehicleType::BicycleScooter->value => 10,
            VehicleType::Motorcycle->value => 15,
            VehicleType::PrivateCar->value => 30,
            VehicleType::SmallCommercial->value => 50,
            VehicleType::LargeCommercial->value => 999,
        ];

        foreach ($vehicleCredits as $vehicleType => $credits) {
            $type = VehicleType::from($vehicleType);

            MarketplaceVehicleType::query()->updateOrCreate(
                ['slug' => $vehicleType],
                [
                    'name' => $type->label(),
                    'max_weight_kg' => $type->maxWeightKg(),
                    'requires_license' => $type->requiresLicense(),
                    'requires_motorized_confirmations' => $type->requiresMotorizedConfirmations(),
                    'accepted_license_types' => $type->acceptedLicenseTypes(),
                    'is_active' => true,
                    'is_advertiser_visible' => true,
                    'sort_order' => array_search($vehicleType, array_keys($vehicleCredits), true) + 1,
                ],
            );

            AdPricingRule::query()->updateOrCreate(
                ['key' => "vehicle.{$vehicleType}"],
                [
                    'label' => "מחיר כלי רכב {$vehicleType}",
                    'component' => 'vehicle',
                    'vehicle_type' => $vehicleType,
                    'credits' => $credits,
                    'is_active' => true,
                ],
            );
        }
    }
}
