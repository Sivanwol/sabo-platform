<?php

namespace Tests\Feature;

use App\Grpc\GrpcWorker;
use App\Grpc\IdentityHandler;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class IdentityHandlerTest extends TestCase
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
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('banned_at')->nullable();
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

    public function test_authenticate_staff_returns_session_fields_without_password(): void
    {
        $user = $this->staffUser('admin');

        $result = (new IdentityHandler)->authenticateStaff([
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertSame((string) $user->id, $result['user_id']);
        $this->assertSame($user->email, $result['email']);
        $this->assertSame(['admin'], $result['roles']);
        $this->assertArrayNotHasKey('password', $result);
    }

    public function test_authenticate_staff_rejects_wrong_password(): void
    {
        $user = $this->staffUser('operator');

        $this->expectException(Forbidden::class);
        (new IdentityHandler)->authenticateStaff([
            'email' => $user->email,
            'password' => 'wrong',
        ]);
    }

    public function test_authenticate_staff_rejects_non_staff_user(): void
    {
        $user = User::query()->create([
            'name' => 'Courier',
            'email' => 'courier@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        Role::findOrCreate('delivery_user', 'web');
        $user->assignRole('delivery_user');

        $this->expectException(Forbidden::class);
        (new IdentityHandler)->authenticateStaff([
            'email' => $user->email,
            'password' => 'password',
        ]);
    }

    public function test_authenticate_staff_requires_email_and_password(): void
    {
        $this->expectException(ValidationFailed::class);
        (new IdentityHandler)->authenticateStaff(['email' => '', 'password' => '']);
    }

    public function test_authenticate_staff_is_backoffice_only(): void
    {
        $user = $this->staffUser('super_admin');

        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('IdentityService', 'AuthenticateStaff', 'PLATFORM_API', [
            'email' => $user->email,
            'password' => 'password',
        ]);
    }

    public function test_grpc_worker_dispatches_authenticate_staff_for_backoffice(): void
    {
        $user = $this->staffUser('admin');

        $result = (new GrpcWorker)->handle('IdentityService', 'AuthenticateStaff', 'BACKOFFICE', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertSame((string) $user->id, $result['user_id']);
    }

    public function test_request_password_reset_returns_token_without_sending_mail(): void
    {
        $user = $this->staffUser('admin');

        $result = (new IdentityHandler)->requestPasswordReset(['email' => $user->email]);

        $this->assertTrue($result['found']);
        $this->assertSame($user->email, $result['email']);
        $this->assertNotSame('', $result['token']);
    }

    public function test_confirm_password_reset_updates_password(): void
    {
        $user = $this->staffUser('operator');
        $token = (new IdentityHandler)->requestPasswordReset(['email' => $user->email])['token'];

        (new IdentityHandler)->confirmPasswordReset([
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $this->assertTrue(Hash::check('new-password', (string) $user->fresh()->password));
        $this->assertFalse((bool) $user->fresh()->must_change_password);
    }

    private function staffUser(string $role): User
    {
        $user = User::query()->create([
            'name' => 'Staff '.$role,
            'email' => $role.'@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}
