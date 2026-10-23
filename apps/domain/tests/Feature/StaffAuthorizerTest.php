<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\StaffAuthorizer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Staff\StaffActor;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffAuthorizerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['model_has_roles', 'roles', 'users', 'activity_log'] as $table) {
            Schema::dropIfExists($table);
        }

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

    public function test_operator_cannot_mutate_ads(): void
    {
        $operator = $this->userWithRole('operator');

        $this->expectException(Forbidden::class);
        (new StaffAuthorizer)->requireCanMutateAds(new StaffActor((string) $operator->id, ['operator']));
    }

    public function test_admin_cannot_moderate_self(): void
    {
        $admin = $this->userWithRole('admin');

        $this->expectException(Forbidden::class);
        (new StaffAuthorizer)->requireCanMutate(
            new StaffActor((string) $admin->id, ['admin']),
            $admin,
        );
    }

    public function test_admin_cannot_moderate_another_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $other = $this->userWithRole('admin');

        $this->expectException(Forbidden::class);
        (new StaffAuthorizer)->requireCanMutate(
            new StaffActor((string) $admin->id, ['admin']),
            $other,
        );
    }

    public function test_admin_can_mutate_delivery_user_and_log(): void
    {
        $admin = $this->userWithRole('admin');
        $courier = $this->userWithRole('delivery_user');
        $auth = new StaffAuthorizer;

        $staff = $auth->requireCanMutate(
            new StaffActor((string) $admin->id, ['admin']),
            $courier,
        );
        $this->assertTrue($staff->is($admin));

        $auth->log($admin, 'user.viewed', $courier, ['id' => $courier->id]);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'user.viewed',
            'causer_id' => $admin->id,
            'subject_id' => $courier->id,
        ]);
    }

    public function test_unknown_actor_is_denied(): void
    {
        $this->expectException(PermissionDenied::class);
        (new StaffAuthorizer)->requireStaff(new StaffActor('missing', ['admin']));
    }

    private function userWithRole(string $role): User
    {
        $user = User::query()->create([
            'name' => $role,
            'email' => $role.'-'.uniqid('', true).'@example.com',
            'status' => 'active',
        ]);
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}
