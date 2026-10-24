<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffUserCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['password_reset_tokens', 'model_has_roles', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('public_number')->nullable();
            $table->string('status')->default('active');
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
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
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_add_creates_staff_user_without_mail(): void
    {
        $this->artisan('staff:user', [
            'action' => 'add',
            '--email' => 'ops@example.com',
            '--role' => 'admin',
            '--name' => 'Ops',
            '--no-mail' => true,
        ])->assertSuccessful();

        $user = User::query()->where('email', 'ops@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue((bool) $user->must_change_password);
    }

    public function test_set_role_refuses_demoting_last_super_admin(): void
    {
        $user = $this->staff('solo@example.com', 'super_admin');

        $this->artisan('staff:user', [
            'action' => 'set-role',
            '--email' => $user->email,
            '--role' => 'admin',
        ])->assertFailed();

        $this->assertTrue($user->fresh()->hasRole('super_admin'));
    }

    public function test_set_role_allows_demote_when_another_super_admin_exists(): void
    {
        $this->staff('a@example.com', 'super_admin');
        $target = $this->staff('b@example.com', 'super_admin');

        $this->artisan('staff:user', [
            'action' => 'set-role',
            '--email' => $target->email,
            '--role' => 'admin',
        ])->assertSuccessful();

        $this->assertTrue($target->fresh()->hasRole('admin'));
        $this->assertFalse($target->fresh()->hasRole('super_admin'));
    }

    public function test_scramble_marks_must_change_password(): void
    {
        $user = $this->staff('scramble@example.com', 'operator');
        $before = (string) $user->password;

        $this->artisan('staff:user', [
            'action' => 'scramble',
            '--email' => $user->email,
            '--no-mail' => true,
        ])->assertSuccessful();

        $fresh = $user->fresh();
        $this->assertNotSame($before, (string) $fresh->password);
        $this->assertTrue((bool) $fresh->must_change_password);
    }

    private function staff(string $email, string $role): User
    {
        $user = User::query()->create([
            'name' => $email,
            'email' => $email,
            'password' => Hash::make('password'),
            'status' => 'active',
            'must_change_password' => false,
            'password_changed_at' => now(),
            'email_verified_at' => now(),
        ]);
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}
