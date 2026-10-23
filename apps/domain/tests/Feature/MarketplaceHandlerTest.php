<?php

namespace Tests\Feature;

use App\Grpc\GrpcWorker;
use App\Models\AdvertiserProfile;
use App\Models\ApplicationSetting;
use App\Models\Category;
use App\Models\City;
use App\Models\CityCreditPrice;
use App\Models\FulfillmentExport;
use App\Models\PublishedAd;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MarketplaceHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['published_ads', 'fulfillment_exports', 'advertiser_profiles', 'application_settings', 'ad_pricing_rules', 'city_credit_prices', 'categories', 'cities', 'model_has_roles', 'roles', 'users', 'activity_log'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('status', 25)->default('active');
            $table->timestamps();
        });
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('icon_key', 50);
            $table->string('color_key', 25)->default('slate');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('city_credit_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('city_id');
            $table->unsignedInteger('pickup_credits')->nullable();
            $table->unsignedInteger('dropoff_credits')->nullable();
            $table->timestamps();
        });
        Schema::create('ad_pricing_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('key');
            $table->string('label');
            $table->string('component');
            $table->string('vehicle_type')->nullable();
            $table->unsignedBigInteger('ad_type_id')->nullable();
            $table->unsignedBigInteger('cargo_type_id')->nullable();
            $table->unsignedInteger('credits')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
        Schema::create('application_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->uuid('updated_by_user_id')->nullable();
            $table->timestamps();
        });
        Schema::create('advertiser_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id')->nullable();
            $table->foreignId('city_id')->nullable();
            $table->string('advertiser_type')->default('private_person');
            $table->string('display_name')->nullable();
            $table->json('product_types')->nullable();
            $table->json('default_courier_payment_methods')->nullable();
            $table->json('operating_days')->nullable();
            $table->json('operating_schedule')->nullable();
            $table->json('packaging_types')->nullable();
            $table->timestamps();
        });
        Schema::create('published_ads', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedInteger('public_number')->unique();
            $table->foreignId('advertiser_profile_id')->nullable();
            $table->foreignId('city_id')->nullable();
            $table->string('title');
            $table->text('body');
            $table->unsignedSmallInteger('delivery_count')->default(1);
            $table->unsignedSmallInteger('live_days')->default(1);
            $table->string('compensation_mode')->nullable();
            $table->unsignedInteger('compensation_amount_minor')->nullable();
            $table->string('compensation_currency')->nullable();
            foreach (['pickup_items', 'destinations', 'required_vehicle_addons', 'courier_payment_methods', 'pricing_snapshot', 'custom_applicant_questions', 'allowed_vehicle_types'] as $json) {
                $table->json($json)->nullable();
            }
            $table->boolean('is_fragile')->default(false);
            $table->boolean('payment_required')->default(true);
            $table->string('payment_status')->default('not_required');
            $table->boolean('is_internal')->default(false);
            $table->unsignedSmallInteger('weight')->default(1);
            $table->string('status')->default('draft');
            $table->text('internal_note')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });
        Schema::create('fulfillment_exports', function (Blueprint $table): void {
            $table->id();
            $table->uuid('published_ad_id');
            $table->foreignId('advertiser_profile_id');
            $table->string('disk')->default('files');
            $table->string('path');
            $table->string('filename');
            $table->json('recipients')->nullable();
            $table->string('status', 25)->default('pending');
            $table->json('mail_payload')->nullable();
            $table->json('download_audit')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('sent_at')->nullable();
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
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_operator_reads_but_cannot_write(): void
    {
        $operator = $this->staff('operator');
        $ad = $this->ad();

        $this->assertSame(3, $this->rpc('GetSettings', [], $operator, ['operator'])['values']['lifetime_days']);
        $this->assertArrayHasKey('total', $this->rpc('SimulatePricing', ['kind' => 'single_delivery'], $operator, ['operator']));

        foreach ([
            ['StaffMarketplaceService', 'SaveSettings', ['values' => ['lifetime_days' => 9]]],
            ['StaffMarketplaceService', 'ModerateAd', ['id' => $ad->id, 'action' => 'suspend']],
            ['StaffMarketplaceService', 'ImproveAdText', ['id' => $ad->id]],
            ['StaffResourceService', 'Save', ['resource' => 'categories', 'data' => ['name' => 'x', 'slug' => 'x', 'icon_key' => 'store']]],
        ] as [$service, $rpc, $payload]) {
            try {
                $this->rpc($rpc, $payload, $operator, ['operator'], $service);
                $this->fail("operator must not {$rpc}");
            } catch (Forbidden) {
                // expected
            }
        }

        $this->assertSame('draft', $ad->fresh()->status);
        $this->assertNull(ApplicationSetting::query()->first());
        $this->assertSame(0, Category::query()->count());
    }

    public function test_wrong_caller_is_denied(): void
    {
        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('StaffMarketplaceService', 'GetSettings', 'PLATFORM_API', [], ['user_id' => 'x', 'roles' => ['admin']]);
    }

    public function test_admin_saves_settings_and_simulates_pricing(): void
    {
        $admin = $this->staff('admin');
        $city = City::query()->create(['name' => 'Haifa']);
        CityCreditPrice::query()->create(['city_id' => $city->id, 'pickup_credits' => 7, 'dropoff_credits' => 9]);

        $saved = $this->rpc('SaveSettings', ['values' => ['lifetime_days' => 9, 'default_city_credits' => 4, 'credit_to_ils_rate' => 2]], $admin, ['admin']);
        $this->assertSame(9, $saved['values']['lifetime_days']);
        $this->assertSame(9, $this->rpc('GetSettings', [], $admin, ['admin'])['values']['lifetime_days']);
        $this->assertDatabaseHas('activity_log', ['description' => 'marketplace.settings.saved', 'causer_id' => $admin->id]);

        $quote = $this->rpc('SimulatePricing', ['kind' => 'single_delivery', 'pickup_city_ids' => [$city->id], 'dropoff_city_ids' => [$city->id]], $admin, ['admin']);
        $this->assertSame(7, $quote['components']['pickup_cities']);
        $this->assertSame(9, $quote['components']['dropoff_cities']);

        $this->expectException(ValidationFailed::class);
        $this->rpc('SimulatePricing', ['kind' => 'nope'], $admin, ['admin']);
    }

    public function test_admin_moderates_ads_with_audit_note(): void
    {
        $admin = $this->staff('admin');
        $ad = $this->ad();

        $this->assertSame('suspended', $this->rpc('ModerateAd', ['id' => $ad->id, 'action' => 'suspend', 'reason' => 'ספאם'], $admin, ['admin'])['status']);
        $fresh = $ad->fresh();
        $this->assertNotNull($fresh->suspended_at);
        $this->assertStringContainsString('ספאם', $fresh->internal_note);

        $this->assertSame('removed', $this->rpc('ModerateAd', ['id' => $ad->id, 'action' => 'remove'], $admin, ['admin'])['status']);
        $this->assertNotNull($ad->fresh()->ends_at);

        $this->assertSame(10, $this->rpc('ModerateAd', ['id' => $ad->id, 'action' => 'promote'], $admin, ['admin'])['weight']);
        $this->assertDatabaseHas('activity_log', ['description' => 'marketplace.ad.promote', 'causer_id' => $admin->id]);

        $this->expectException(ValidationFailed::class);
        $this->rpc('ModerateAd', ['id' => $ad->id, 'action' => 'delete'], $admin, ['admin']);
    }

    public function test_admin_improves_ad_text_in_hebrew(): void
    {
        $admin = $this->staff('admin');
        $ad = $this->ad();

        $body = $this->rpc('ImproveAdText', ['id' => $ad->id], $admin, ['admin'])['body'];

        $this->assertStringContainsString('להגשת מועמדות', $body);
        $this->assertSame($body, $ad->fresh()->body);
    }

    public function test_export_download_is_audited_and_returns_file_id(): void
    {
        $operator = $this->staff('operator');
        $ad = $this->ad();
        $export = FulfillmentExport::query()->create([
            'published_ad_id' => $ad->id, 'advertiser_profile_id' => 1, 'path' => 'file-ulid', 'filename' => 'a.csv', 'status' => 'generated',
        ]);

        $out = $this->rpc('AuthorizeExportDownload', ['id' => $export->id], $operator, ['operator']);

        $this->assertSame(['file_id' => 'file-ulid', 'filename' => 'a.csv'], $out);
        $this->assertSame((string) $operator->id, $export->fresh()->download_audit[0]['user_id']);
    }

    public function test_marketplace_resources_crud_and_read_only_tables(): void
    {
        $admin = $this->staff('admin');
        $ad = $this->ad();

        $saved = $this->rpc('Save', ['resource' => 'categories', 'data' => ['name' => 'מסעדות', 'slug' => 'restaurants', 'icon_key' => 'utensils', 'is_active' => true]], $admin, ['admin'], 'StaffResourceService');
        $this->assertSame('מסעדות', $saved['data']['name']);

        $page = $this->rpc('List', ['resource' => 'published_ads', 'search' => 'משלוח'], $admin, ['admin'], 'StaffResourceService');
        $this->assertSame([(string) $ad->id], array_column($page['data'], 'id'));
        $this->assertSame('Haifa', $page['data'][0]['city_name']);

        foreach (['published_ads', 'fulfillment_exports', 'advertiser_profiles', 'courier_profiles', 'applicant_leads'] as $resource) {
            try {
                $this->rpc('Save', ['resource' => $resource, 'data' => ['title' => 'x']], $admin, ['admin'], 'StaffResourceService');
                $this->fail("{$resource} must be read-only");
            } catch (Forbidden) {
                // expected: even admins cannot write these through the generic resource
            }
        }
        $this->assertSame('משלוח פיצות', $ad->fresh()->title);
    }

    private function ad(): PublishedAd
    {
        $city = City::query()->firstOrCreate(['name' => 'Haifa']);
        $profile = AdvertiserProfile::query()->create(['display_name' => 'פיצה', 'city_id' => $city->id]);

        return PublishedAd::query()->create([
            'advertiser_profile_id' => $profile->id,
            'city_id' => $city->id,
            'title' => 'משלוח פיצות',
            'body' => 'דרוש שליח לערב',
            'weight' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $roles
     * @return array<string, mixed>
     */
    private function rpc(string $rpc, array $payload, User $actor, array $roles, string $service = 'StaffMarketplaceService'): array
    {
        return (new GrpcWorker)->handle($service, $rpc, 'BACKOFFICE', $payload, ['user_id' => (string) $actor->id, 'roles' => $roles]) ?? [];
    }

    private function staff(string $role): User
    {
        $user = User::query()->create(['name' => $role, 'email' => $role.'@example.com']);
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}
