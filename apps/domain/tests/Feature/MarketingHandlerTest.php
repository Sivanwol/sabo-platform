<?php

namespace Tests\Feature;

use App\Enums\FaqPlacement;
use App\Grpc\GrpcWorker;
use App\Grpc\MarketingHandler;
use App\Models\City;
use App\Models\MarketingFaq;
use App\Models\User;
use App\Support\CurrentStaffActor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Staff\StaffActor;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MarketingHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'marketing_faqs',
            'marketing_recommendations',
            'application_settings',
            'published_ads',
            'advertiser_profiles',
            'courier_profiles',
            'courier_vehicles',
            'cities',
            'users',
            'model_has_roles',
            'roles',
            'activity_log',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('application_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->uuid('updated_by_user_id')->nullable();
            $table->timestamps();
        });
        Schema::create('marketing_faqs', function (Blueprint $table): void {
            $table->id();
            $table->string('placement', 40)->default('home');
            $table->string('question', 200);
            $table->text('answer');
            $table->string('image_file_id')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('marketing_recommendations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('advertiser_profile_id');
            $table->string('body', 280);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('status')->default('active');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('public_number')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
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
        Schema::create('advertiser_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id');
            $table->string('advertiser_type')->default('business');
            $table->string('display_name')->nullable();
            $table->timestamps();
        });
        Schema::create('published_ads', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('title')->nullable();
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
        Schema::create('courier_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id');
            $table->timestamps();
        });
        Schema::create('courier_vehicles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('courier_profile_id');
            $table->string('vehicle_type')->nullable();
            $table->timestamps();
        });
    }

    public function test_home_payload_cities_include_coordinates_when_set(): void
    {
        City::query()->create([
            'name' => 'תל אביב - יפו',
            'slug' => 'tel-aviv-yafo',
            'status' => 'active',
            'latitude' => 32.07641,
            'longitude' => 34.78947,
        ]);

        $payload = (new MarketingHandler)->getHomePayload([]);
        $cities = $payload['shared']['cities'] ?? $payload['cities'] ?? [];

        $this->assertCount(1, $cities);
        $this->assertEqualsWithDelta(32.07641, $cities[0]['lat'], 0.000_01);
        $this->assertEqualsWithDelta(34.78947, $cities[0]['lng'], 0.000_01);
    }

    public function test_home_payload_uses_home_placement_faqs(): void
    {
        MarketingFaq::factory()->placedAt(FaqPlacement::Home)->create(['question' => 'Home Q', 'is_published' => true]);
        MarketingFaq::factory()->placedAt(FaqPlacement::CourierQuestions)->create(['question' => 'Courier Q', 'is_published' => true]);

        $payload = (new MarketingHandler)->getHomePayload([]);

        $this->assertCount(1, $payload['faqs']);
        $this->assertSame('Home Q', $payload['faqs'][0]['question']);
    }

    public function test_courier_payload_includes_highlights(): void
    {
        MarketingFaq::factory()->placedAt(FaqPlacement::CourierQuestions)->create(['question' => 'Q', 'is_published' => true]);
        MarketingFaq::factory()->placedAt(FaqPlacement::CourierHighlights)->create(['question' => 'H', 'is_published' => true]);

        $payload = (new MarketingHandler)->getCourierPayload([]);

        $this->assertSame('Q', $payload['faqs'][0]['question']);
        $this->assertSame('H', $payload['faq_highlights'][0]['question']);
    }

    public function test_advertiser_payload_includes_highlights(): void
    {
        MarketingFaq::factory()->placedAt(FaqPlacement::AdvertiserQuestions)->create(['question' => 'AQ', 'is_published' => true]);
        MarketingFaq::factory()->placedAt(FaqPlacement::AdvertiserHighlights)->create(['question' => 'AH', 'is_published' => true]);
        MarketingFaq::factory()->placedAt(FaqPlacement::CourierQuestions)->create(['question' => 'CQ', 'is_published' => true]);

        $payload = (new MarketingHandler)->getAdvertiserPayload([]);

        $this->assertSame('AQ', $payload['faqs'][0]['question']);
        $this->assertSame('AH', $payload['faq_highlights'][0]['question']);
    }

    public function test_backoffice_caller_rejected_on_home_payload(): void
    {
        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('MarketingService', 'GetHomePayload', 'BACKOFFICE', []);
    }

    public function test_platform_api_can_read_home_payload(): void
    {
        $result = (new GrpcWorker)->handle('MarketingService', 'GetHomePayload', 'PLATFORM_API', []);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('shared', $result);
    }

    public function test_settings_round_trip_keeps_default_period(): void
    {
        $this->actingAsStaffAdmin();
        $handler = new MarketingHandler;
        $saved = $handler->upsertHomeSettings([
            'carousel_interval_seconds' => 20,
            'courier_packages' => [],
            'customer_packages' => [],
            'packages_section' => [],
            'package_recommendation' => [],
        ]);

        $this->assertSame('monthly', $saved['packages_section']['default_period']);
        $this->assertSame(20, $handler->getHomeSettings()['carousel_interval_seconds']);
    }

    public function test_settings_round_trip_keeps_discount_and_promo(): void
    {
        $this->actingAsStaffAdmin();
        $handler = new MarketingHandler;
        $saved = $handler->upsertHomeSettings([
            'carousel_interval_seconds' => 20,
            'courier_packages' => [
                [
                    'title' => 'שליח מקצועי',
                    'subtitle' => '',
                    'cta_label' => 'הרשמה',
                    'features' => ['גישה לסטטיסטיקות', 'עד 50 הצעות'],
                    'details_label' => 'לפירוט המלא',
                    'details_url' => 'https://example.com/details',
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
            'packages_section' => [],
            'package_recommendation' => [],
            'promo' => [
                'enabled' => true,
                'title' => 'מבצע השקה למצטרפים חדשים!',
                'subtitle' => 'עד סוף החודש',
                'period' => 'yearly',
            ],
        ]);

        $this->assertSame(40, $saved['courier_packages'][0]['pricing']['yearly']['discount_percent']);
        $this->assertSame(250, $saved['courier_packages'][0]['pricing']['yearly']['price_ils']);
        $this->assertSame(['גישה לסטטיסטיקות', 'עד 50 הצעות'], $saved['courier_packages'][0]['features']);
        $this->assertSame('לפירוט המלא', $saved['courier_packages'][0]['details_label']);
        $this->assertSame('https://example.com/details', $saved['courier_packages'][0]['details_url']);
        $this->assertTrue($saved['promo']['enabled']);
        $this->assertSame('yearly', $saved['promo']['period']);
        $this->assertSame(
            'מבצע השקה למצטרפים חדשים!',
            $handler->getHomeSettings()['promo']['title'],
        );
    }

    private function actingAsStaffAdmin(): void
    {
        $user = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid('', true).'@example.com',
            'status' => 'active',
        ]);
        Role::findOrCreate('admin', 'web');
        $user->assignRole('admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        CurrentStaffActor::set(new StaffActor((string) $user->id, ['admin']));
    }

    protected function tearDown(): void
    {
        CurrentStaffActor::clear();
        parent::tearDown();
    }
}
