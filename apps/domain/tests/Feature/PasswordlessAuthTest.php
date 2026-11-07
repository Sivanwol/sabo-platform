<?php

namespace Tests\Feature;

use App\Grpc\IdentityHandler;
use App\Models\City;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PasswordlessAuthTest extends TestCase
{
    private IdentityHandler $identity;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'courier_profiles',
            'advertiser_profiles',
            'user_sessions',
            'phone_verification_codes',
            'sms_delivery_events',
            'cities',
            'model_has_roles',
            'roles',
            'users',
            'activity_log',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->string('phone')->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('public_number')->nullable();
            $table->string('account_type', 30)->nullable();
            $table->string('user_type', 30)->nullable();
            $table->boolean('unlimited_access')->default(false);
            $table->string('registration_source', 30)->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('address_line')->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->boolean('marketing_opt_in')->default(false);
            $table->string('status')->default('pending');
            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->timestamp('onboarding_expires_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('banned_at')->nullable();
            $table->unsignedBigInteger('residential_city_id')->nullable();
            $table->timestamps();
        });
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
        Schema::create('advertiser_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id')->unique();
            $table->unsignedBigInteger('city_id');
            $table->string('advertiser_type', 25)->default('private_person');
            $table->string('street')->default('');
            $table->string('building_number', 50)->default('');
            $table->json('product_types')->default('[]');
            $table->json('default_courier_payment_methods')->default('[]');
            $table->json('operating_days')->default('[]');
            $table->json('operating_schedule')->default('{}');
            $table->json('packaging_types')->default('[]');
            $table->timestamps();
        });
        Schema::create('courier_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id')->unique();
            $table->unsignedBigInteger('city_id');
            $table->string('vehicle_type', 50);
            $table->json('vehicle_accessories')->default('[]');
            $table->json('equipment')->default('[]');
            $table->json('license_types')->default('[]');
            $table->json('payment_methods')->default('[]');
            $table->json('board_preferences')->default('{}');
            $table->timestamps();
        });
        Schema::create('user_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id');
            $table->uuid('impersonator_user_id')->nullable();
            $table->string('return_url', 500)->nullable();
            $table->string('session_id')->unique();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('phone_verification_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 255)->index();
            $table->string('code_hash');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('ip', 45)->nullable();
            $table->timestamp('sent_at');
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('sms_delivery_events', function (Blueprint $table): void {
            $table->id();
            $table->string('purpose', 50)->default('phone_verification');
            $table->string('provider', 50)->nullable();
            $table->string('recipient');
            $table->string('status', 25)->default('sending');
            $table->string('provider_message_id')->nullable();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->json('context')->default('{}');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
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

        City::query()->create(['name' => 'תל אביב']);
        Role::findOrCreate('delivery_user', 'web');
        Role::findOrCreate('advertiser_user', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->identity = new IdentityHandler;
    }

    public function test_registration_otp_session_and_role_selection(): void
    {
        $draft = $this->identity->saveRegistrationDraft([
            'registration_source' => 'shaliach',
            'first_name' => 'דני',
            'last_name' => 'כהן',
            'phone' => '0501234567',
            'email' => 'dani@example.com',
            'gender' => 'male',
            'address_line' => 'הרצל 1',
            'terms_accepted' => true,
            'marketing_opt_in' => false,
        ]);

        $user = User::query()->findOrFail($draft['user_id']);
        $this->assertSame('pending', $user->status);
        $this->assertNull($user->password);
        $this->assertNotNull($user->terms_accepted_at);

        $otp = $this->identity->sendRegistrationCode([
            'phone' => '0501234567',
            'email' => 'dani@example.com',
        ]);
        $this->assertSame('sms', $otp['channel']);
        $this->assertMatchesRegularExpression('/^\d{5}$/', $otp['code']);
        $this->assertNotSame('', $otp['sms_body']);
        $this->assertStringContainsString($otp['code'], $otp['sms_body']);

        $session = $this->identity->verifyRegistrationCode([
            'identifier' => '0501234567',
            'code' => $otp['code'],
        ]);
        $this->assertNotSame('', $session['session_token']);
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertDatabaseHas('user_sessions', [
            'user_id' => $user->id,
            'session_id' => hash('sha256', $session['session_token']),
        ]);

        $selected = $this->identity->selectRegistrationRole([
            'session_token' => $session['session_token'],
            'role' => 'private_person',
        ]);
        $fresh = $user->fresh();
        $this->assertSame('active', $fresh->status);
        $this->assertSame('private_person', $fresh->user_type);
        $this->assertTrue((bool) $fresh->unlimited_access);
        $this->assertTrue($fresh->hasRole('advertiser_user'));
        $this->assertNotNull($fresh->onboarding_completed_at);
        $this->assertSame('private_person', $selected['user']['user_type']);
        $this->assertDatabaseHas('advertiser_profiles', [
            'user_id' => $user->id,
            'advertiser_type' => 'private_person',
        ]);
    }

    public function test_login_otp_by_email_and_logout(): void
    {
        $user = User::query()->create([
            'first_name' => 'מיכל',
            'last_name' => 'לוי',
            'name' => 'מיכל לוי',
            'email' => 'michal@example.com',
            'phone' => '0507654321',
            'status' => 'active',
            'user_type' => 'business',
            'account_type' => 'advertiser',
            'onboarding_completed_at' => now(),
        ]);
        $user->assignRole('advertiser_user');

        $otp = $this->identity->sendCustomerLoginCode(['identifier' => 'michal@example.com']);
        $this->assertSame('email', $otp['channel']);
        $this->assertSame('michal@example.com', $otp['email']);
        $this->assertMatchesRegularExpression('/^\d{5}$/', $otp['code']);

        $row = DB::table('phone_verification_codes')->where('phone', 'michal@example.com')->latest('id')->first();
        $this->assertTrue(Hash::check($otp['code'], $row->code_hash));

        $session = $this->identity->verifyCustomerLoginCode([
            'identifier' => 'michal@example.com',
            'code' => $otp['code'],
        ]);
        $this->assertSame((string) $user->id, $session['user']['id']);

        $lookup = $this->identity->getCustomerSession(['session_token' => $session['session_token']]);
        $this->assertSame('', $lookup['session_token']);
        $this->assertSame((string) $user->id, $lookup['user']['id']);

        $this->identity->logoutCustomerSession(['session_token' => $session['session_token']]);
        $this->assertNotNull(UserSession::query()->where('session_id', hash('sha256', $session['session_token']))->value('revoked_at'));
    }

    public function test_record_sms_delivery_stores_event_without_provider_call(): void
    {
        $this->identity->recordSmsDelivery([
            'phone' => '0501234567',
            'template_key' => 'platform.login_code',
            'provider' => 'mailpit',
            'provider_message_id' => 'msg-1',
            'status' => 'mirrored',
            'error' => '',
        ]);

        $this->assertDatabaseHas('sms_delivery_events', [
            'recipient' => '0501234567',
            'provider' => 'mailpit',
            'status' => 'mirrored',
            'purpose' => 'platform.login_code',
        ]);
    }
}
