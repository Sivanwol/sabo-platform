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

        foreach (['model_has_roles', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('public_number')->nullable();
            $table->string('status')->default('active');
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
