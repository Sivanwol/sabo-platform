<?php

namespace Tests\Feature;

use App\Domain\Mail\LaravelOutboundMailService;
use App\Grpc\GrpcWorker;
use App\Models\ApplicationSetting;
use App\Models\MonthlyCreditOverride;
use App\Models\User;
use App\Models\UserModerationEvent;
use App\Models\VehicleDuplicateReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffSystemHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['monthly_credit_overrides', 'vehicle_duplicate_reports', 'mail_delivery_events', 'user_moderation_events', 'application_settings', 'password_reset_tokens', 'advertiser_profiles', 'courier_profiles', 'model_has_roles', 'roles', 'users', 'activity_log'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('public_number')->nullable();
            $table->string('account_type')->nullable();
            $table->string('status')->default('active');
            $table->string('password')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('suspended_until')->nullable();
            $table->timestamp('banned_at')->nullable();
            $table->json('ban_targets')->nullable();
            $table->text('moderation_reason')->nullable();
            $table->uuid('moderated_by_user_id')->nullable();
            $table->timestamp('gdpr_deleted_at')->nullable();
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
        Schema::create('advertiser_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id');
        });
        Schema::create('courier_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id');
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
        Schema::create('user_moderation_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('target_user_id')->nullable();
            $table->uuid('actor_user_id')->nullable();
            $table->string('action', 50);
            $table->string('status_from', 25)->nullable();
            $table->string('status_to', 25)->nullable();
            $table->string('reason_category', 50)->nullable();
            $table->text('reason')->nullable();
            $table->json('ban_targets')->nullable();
            $table->string('target_email')->nullable();
            $table->string('target_phone')->nullable();
            $table->string('target_account_type', 30)->nullable();
            $table->json('target_roles')->nullable();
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
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('vehicle_duplicate_reports', function (Blueprint $table): void {
            $table->id();
            $table->string('vehicle_identifier');
            $table->string('normalized_vehicle_identifier');
            $table->uuid('attempting_user_id');
            $table->uuid('existing_user_id');
            $table->unsignedBigInteger('existing_courier_vehicle_id')->nullable();
            $table->string('context', 50);
            $table->string('attempting_phone')->nullable();
            $table->string('existing_phone')->nullable();
            $table->string('status', 25)->default('open');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
        Schema::create('mail_delivery_events', function (Blueprint $table): void {
            $table->id();
            $table->string('template_key');
            $table->string('mailer', 50)->nullable();
            $table->string('recipient');
            $table->string('subject')->nullable();
            $table->string('status', 25)->default('queued');
            $table->string('provider_message_id')->nullable();
            $table->json('context')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('monthly_credit_overrides', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id');
            $table->uuid('updated_by_user_id')->nullable();
            $table->boolean('is_excluded')->default(false);
            $table->unsignedInteger('credits')->nullable();
            $table->string('reason')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        LaravelOutboundMailService::$pending = [];
    }

    public function test_admin_suspends_releases_and_bans_a_courier_with_audit_events(): void
    {
        $admin = $this->staff('admin');
        $courier = $this->staff('delivery_user');

        $suspended = $this->moderation('Suspend', ['user_id' => $courier->id, 'reason_category' => 'behavior', 'reason' => 'ספאם'], $admin);
        $this->assertSame('suspended', $suspended['status']);
        $this->assertNotNull($courier->fresh()->suspended_at);

        $this->assertSame('active', $this->moderation('Release', ['user_id' => $courier->id], $admin)['status']);
        $this->assertSame('banned', $this->moderation('Ban', ['user_id' => $courier->id, 'ban_targets' => 'email', 'reason_category' => 'security', 'reason' => 'הונאה'], $admin)['status']);

        $this->assertSame(['suspended', 'released', 'banned'], UserModerationEvent::query()->orderBy('id')->pluck('action')->all());
        $this->assertSame(['email'], $courier->fresh()->ban_targets);
    }

    public function test_password_reset_queues_a_template_mail_and_logs(): void
    {
        $admin = $this->staff('admin');
        $courier = $this->staff('delivery_user');

        $this->moderation('SendPasswordReset', ['user_id' => $courier->id], $admin);

        $this->assertSame('auth.password_reset', LaravelOutboundMailService::$pending[0]['template']);
        $this->assertSame($courier->email, LaravelOutboundMailService::$pending[0]['recipients']);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $courier->email]);
        $this->assertDatabaseHas('user_moderation_events', ['action' => 'password_reset_link_sent', 'target_user_id' => $courier->id]);
    }

    public function test_admin_creates_a_courier_and_queues_password_reset(): void
    {
        $admin = $this->staff('admin');
        Role::findOrCreate('delivery_user', 'web');

        $created = $this->moderation('CreateUser', [
            'name' => 'שליח חדש',
            'email' => 'new-courier@example.com',
            'role' => 'delivery_user',
        ], $admin);

        $user = User::query()->findOrFail($created['id']);
        $this->assertSame('pending', $created['status']);
        $this->assertSame('delivery', $user->account_type);
        $this->assertTrue((bool) $user->must_change_password);
        $this->assertTrue($user->hasRole('delivery_user'));
        $this->assertSame('auth.password_reset', LaravelOutboundMailService::$pending[0]['template']);
        $this->assertDatabaseHas('user_moderation_events', [
            'action' => 'user_created',
            'target_user_id' => $user->id,
            'actor_user_id' => $admin->id,
        ]);
    }

    public function test_operator_cannot_create_users_and_admin_cannot_assign_super_admin(): void
    {
        $operator = $this->staff('operator');
        $admin = $this->staff('admin');
        Role::findOrCreate('delivery_user', 'web');
        Role::findOrCreate('super_admin', 'web');

        try {
            $this->moderation('CreateUser', [
                'name' => 'x',
                'email' => 'op-create@example.com',
                'role' => 'delivery_user',
            ], $operator);
            $this->fail('operator CreateUser must be refused');
        } catch (Forbidden) {
            // expected
        }

        try {
            $this->moderation('CreateUser', [
                'name' => 'x',
                'email' => 'super-create@example.com',
                'role' => 'super_admin',
            ], $admin);
            $this->fail('CreateUser super_admin must be refused');
        } catch (Forbidden) {
            // expected
        }

        $this->assertSame(0, User::query()->whereIn('email', ['op-create@example.com', 'super-create@example.com'])->count());
    }

    public function test_operator_is_denied_every_moderation_action_and_it_is_logged(): void
    {
        $operator = $this->staff('operator');
        $courier = $this->staff('delivery_user');

        foreach ([
            ['Suspend', ['reason_category' => 'other', 'reason' => 'x']],
            ['Release', []],
            ['Ban', ['ban_targets' => 'both', 'reason_category' => 'other', 'reason' => 'x']],
            ['SendPasswordReset', []],
            ['SetRole', ['role' => 'operator']],
        ] as [$rpc, $extra]) {
            try {
                $this->moderation($rpc, ['user_id' => $courier->id, ...$extra], $operator);
                $this->fail("operator must not {$rpc}");
            } catch (Forbidden) {
                // expected
            }
        }

        $this->assertSame('active', $courier->fresh()->status);
        $this->assertSame(5, UserModerationEvent::query()->where('action', 'blocked_staff_action')->count());
    }

    public function test_nobody_moderates_self_and_super_admin_is_untouchable(): void
    {
        $admin = $this->staff('admin');
        $super = $this->staff('super_admin');
        $otherSuper = $this->staff('super_admin');
        $otherAdmin = $this->staff('admin');

        foreach ([[$admin, $admin], [$super, $super], [$super, $otherSuper], [$admin, $super], [$admin, $otherAdmin]] as [$actor, $target]) {
            try {
                $this->moderation('Suspend', ['user_id' => $target->id, 'reason_category' => 'other', 'reason' => 'x'], $actor);
                $this->fail("{$actor->name} must not moderate {$target->name}");
            } catch (Forbidden) {
                // expected
            }
        }

        $this->assertSame(0, User::query()->where('status', 'suspended')->count());
        // A super admin still moderates a lower role.
        $this->assertSame('suspended', $this->moderation('Suspend', ['user_id' => $otherAdmin->id, 'reason_category' => 'other', 'reason' => 'x'], $super)['status']);
    }

    public function test_moderation_needs_a_reason_and_valid_choices(): void
    {
        $admin = $this->staff('admin');
        $courier = $this->staff('delivery_user');

        foreach ([
            ['Suspend', ['reason_category' => 'behavior', 'reason' => '']],
            ['Suspend', ['reason_category' => 'nope', 'reason' => 'x']],
            ['Ban', ['ban_targets' => 'fax', 'reason_category' => 'other', 'reason' => 'x']],
            ['Release', []],
        ] as [$rpc, $extra]) {
            try {
                $this->moderation($rpc, ['user_id' => $courier->id, ...$extra], $admin);
                $this->fail("{$rpc} must be rejected");
            } catch (ValidationFailed) {
                // expected
            }
        }
        $this->assertSame('active', $courier->fresh()->status);
    }

    public function test_set_role_obeys_the_hierarchy(): void
    {
        $admin = $this->staff('admin');
        $courier = $this->staff('delivery_user');
        Role::findOrCreate('advertiser_user', 'web');

        $this->moderation('SetRole', ['user_id' => $courier->id, 'role' => 'advertiser_user'], $admin);
        $this->assertSame(['advertiser_user'], $courier->fresh()->getRoleNames()->all());
        $this->assertDatabaseHas('user_moderation_events', ['action' => 'role_updated', 'target_user_id' => $courier->id]);

        foreach (['admin', 'super_admin'] as $role) {
            try {
                $this->moderation('SetRole', ['user_id' => $courier->id, 'role' => $role], $admin);
                $this->fail("admin must not assign {$role}");
            } catch (Forbidden) {
                // expected
            }
        }
    }

    public function test_unknown_user_wrong_caller_and_missing_actor(): void
    {
        $admin = $this->staff('admin');

        try {
            $this->moderation('Release', ['user_id' => 'missing'], $admin);
            $this->fail('unknown user');
        } catch (NotFound) {
            // expected
        }

        try {
            (new GrpcWorker)->handle('StaffModerationService', 'Suspend', 'PLATFORM_API', [], ['user_id' => $admin->id, 'roles' => ['admin']]);
            $this->fail('wrong caller');
        } catch (PermissionDenied) {
            // expected
        }

        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('StaffModerationService', 'Suspend', 'BACKOFFICE', []);
    }

    public function test_resolve_vehicle_duplicate_is_admin_only(): void
    {
        $admin = $this->staff('admin');
        $operator = $this->staff('operator');
        $courier = $this->staff('delivery_user');
        $report = VehicleDuplicateReport::query()->create([
            'vehicle_identifier' => '12-345-67', 'normalized_vehicle_identifier' => '1234567',
            'attempting_user_id' => $courier->id, 'existing_user_id' => $admin->id, 'context' => 'profile',
        ]);

        try {
            $this->system('ResolveVehicleDuplicate', ['id' => (string) $report->id], $operator);
            $this->fail('operator must not resolve');
        } catch (Forbidden) {
            // expected
        }
        $this->assertSame('open', $report->fresh()->status);

        $this->assertSame('resolved', $this->system('ResolveVehicleDuplicate', ['id' => (string) $report->id], $admin)['status']);
        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertDatabaseHas('activity_log', ['description' => 'staff.vehicle_duplicate.resolved', 'causer_id' => $admin->id]);
    }

    public function test_settings_round_trip_for_every_group(): void
    {
        $admin = $this->staff('admin');

        $general = ['site_name' => 'סאבו', 'site_description' => 'תיאור', 'seo_tags' => 'a,b', 'footer_text' => 'פוטר', 'footer_link_label' => 'קישור', 'footer_link_url' => 'https://example.com'];
        $credit = ['free_grant_enabled' => false, 'free_grant_credits' => 90, 'free_grant_frequency' => 'daily', 'exclude_payment_problems' => true, 'pending_cleanup_enabled' => true, 'pending_cleanup_days' => 30, 'pending_cleanup_frequency' => 'weekly'];

        foreach ([
            ['general', $general],
            ['credit_automation', $credit],
            ['maintenance', ['enabled' => true]],
            ['social_login', ['enabled' => true]],
            ['phone_mfa', ['enabled' => true]],
            ['sms_templates', ['registration_code' => 'קוד {{ code }}']],
        ] as [$group, $values]) {
            $saved = $this->system('UpsertSettings', ['group' => $group, 'values' => $values], $admin);
            $read = $this->system('GetSettings', ['group' => $group], $admin);

            $this->assertSame($saved['values'], $read['values'], $group);
            foreach ($values as $key => $value) {
                $this->assertSame($value, $read['values'][$key], "{$group}.{$key}");
            }
        }
        $this->assertSame(6, Activity::query()->where('description', 'staff.settings.saved')->count());
        $this->assertTrue(ApplicationSetting::query()->where('key', 'maintenance')->first()->value['enabled']);
    }

    public function test_settings_reject_bad_values_and_unknown_groups(): void
    {
        $admin = $this->staff('admin');

        foreach ([
            ['credit_automation', ['free_grant_credits' => 9999]],
            ['maintenance', []],
            ['general', ['site_name' => '']],
        ] as [$group, $values]) {
            try {
                $this->system('UpsertSettings', ['group' => $group, 'values' => $values], $admin);
                $this->fail("{$group} must be rejected");
            } catch (ValidationFailed) {
                // expected
            }
        }

        $this->expectException(NotFound::class);
        $this->system('GetSettings', ['group' => 'nope'], $admin);
    }

    public function test_operator_reads_settings_but_cannot_save(): void
    {
        $operator = $this->staff('operator');

        $this->assertFalse($this->system('GetSettings', ['group' => 'maintenance'], $operator)['values']['enabled']);

        $this->expectException(Forbidden::class);
        $this->system('UpsertSettings', ['group' => 'maintenance', 'values' => ['enabled' => true]], $operator);
    }

    public function test_users_list_filters_by_role_and_hides_gdpr_deleted(): void
    {
        $admin = $this->staff('admin');
        $courier = $this->staff('delivery_user');
        $this->staff('advertiser_user');
        $gone = $this->staff('delivery_user');
        $gone->forceFill(['gdpr_deleted_at' => now()])->save();

        $page = $this->resource('List', ['resource' => 'users', 'filters' => ['role' => 'delivery_user']], $admin);

        $this->assertSame([$courier->id], array_column($page['data'], 'id'));
        $this->assertSame(['delivery_user'], $page['data'][0]['roles']);
    }

    public function test_read_only_resources_list_for_operators_but_never_save_or_delete(): void
    {
        $operator = $this->staff('operator');
        $admin = $this->staff('admin');
        $courier = $this->staff('delivery_user');
        $report = VehicleDuplicateReport::query()->create([
            'vehicle_identifier' => '12-345-67', 'normalized_vehicle_identifier' => '1234567',
            'attempting_user_id' => $courier->id, 'existing_user_id' => $admin->id, 'context' => 'profile',
        ]);
        UserModerationEvent::query()->create(['action' => 'suspended', 'actor_user_id' => $admin->id, 'target_user_id' => $courier->id, 'target_email' => $courier->email]);
        activity()->causedBy($admin)->log('x');

        $duplicates = $this->resource('List', ['resource' => 'vehicle_duplicate_reports', 'search' => $courier->email], $operator);
        $this->assertSame($courier->email, $duplicates['data'][0]['attempting_email']);
        $this->assertSame($admin->email, $this->resource('List', ['resource' => 'user_moderation_events'], $operator)['data'][0]['actor_email']);
        $this->assertNotEmpty($this->resource('List', ['resource' => 'activities'], $operator)['data']);
        $this->assertSame([], $this->resource('List', ['resource' => 'mail_delivery_events'], $operator)['data']);

        foreach (['vehicle_duplicate_reports', 'user_moderation_events', 'activities', 'mail_delivery_events'] as $resource) {
            foreach ([$operator, $admin] as $actor) {
                foreach ([['Save', ['resource' => $resource, 'id' => (string) $report->id, 'data' => ['status' => 'resolved']]], ['Delete', ['resource' => $resource, 'id' => (string) $report->id]]] as [$rpc, $payload]) {
                    try {
                        $this->resource($rpc, $payload, $actor);
                        $this->fail("{$resource} {$rpc} must be refused");
                    } catch (Forbidden|NotFound) {
                        // expected
                    }
                }
            }
        }
        $this->assertSame('open', $report->fresh()->status);
    }

    public function test_monthly_credit_overrides_are_admin_writable_and_operator_readable(): void
    {
        $operator = $this->staff('operator');
        $admin = $this->staff('admin');
        $courier = $this->staff('delivery_user');

        $saved = $this->resource('Save', ['resource' => 'monthly_credit_overrides', 'data' => ['user_id' => $courier->id, 'is_excluded' => true, 'reason' => 'בדיקה']], $admin);
        $this->assertSame($courier->email, $saved['data']['user_email']);
        $this->assertSame(1, MonthlyCreditOverride::query()->count());
        $this->assertSame($saved['data']['id'], $this->resource('List', ['resource' => 'monthly_credit_overrides', 'search' => $courier->email], $operator)['data'][0]['id']);

        $this->expectException(Forbidden::class);
        $this->resource('Delete', ['resource' => 'monthly_credit_overrides', 'id' => $saved['data']['id']], $operator);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function moderation(string $rpc, array $payload, User $actor): array
    {
        return $this->rpc('StaffModerationService', $rpc, $payload, $actor);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function system(string $rpc, array $payload, User $actor): array
    {
        return $this->rpc('StaffSystemService', $rpc, $payload, $actor);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function resource(string $rpc, array $payload, User $actor): array
    {
        return $this->rpc('StaffResourceService', $rpc, $payload, $actor);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function rpc(string $service, string $rpc, array $payload, User $actor): array
    {
        return (new GrpcWorker)->handle($service, $rpc, 'BACKOFFICE', $payload, [
            'user_id' => (string) $actor->id,
            'roles' => $actor->getRoleNames()->all(),
        ]) ?? [];
    }

    private function staff(string $role): User
    {
        $user = User::query()->create([
            'name' => $role,
            'email' => str_replace('_', '-', $role).'-'.uniqid('', true).'@example.com',
            'onboarding_completed_at' => now(),
        ]);
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}
