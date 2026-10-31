<?php

namespace Tests\Feature;

use App\Grpc\DashboardHandler;
use App\Grpc\GrpcWorker;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['advertiser_profiles', 'model_has_roles', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('public_number')->nullable();
            $table->string('user_type', 30)->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
        Schema::create('advertiser_profiles', function (Blueprint $table): void {
            $table->id();
            $table->uuid('user_id');
            $table->string('advertiser_type', 25)->default('private_person');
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
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-23 15:00:00', 'Asia/Jerusalem'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_get_user_stats_excludes_staff_and_counts_roles(): void
    {
        $this->userWithRole('advertiser_user', '2026-10-20 10:00:00');
        $this->userWithRole('advertiser_user', '2026-10-23 09:00:00');
        $this->userWithRole('delivery_user', '2026-10-23 11:00:00');
        $this->userWithRole('admin', '2026-10-23 08:00:00');
        $this->userWithRole('operator', '2026-10-22 08:00:00');
        $this->userWithRole('super_admin', '2026-10-21 08:00:00');

        $stats = (new DashboardHandler)->getUserStats();

        $this->assertSame(3, $stats['total_users']);
        $this->assertSame(2, $stats['businesses']);
        $this->assertSame(1, $stats['couriers']);
        $this->assertSame(0, $stats['private_customers']);
        $this->assertSame(3, $stats['weekly_total']);
        $this->assertCount(7, $stats['daily']);
        $this->assertSame('2026-10-17', $stats['daily'][0]['date']);
        $this->assertSame('2026-10-23', $stats['daily'][6]['date']);
        $this->assertSame(2, $stats['daily'][6]['total']);
        $this->assertSame(1, $stats['daily'][6]['businesses']);
        $this->assertSame(1, $stats['daily'][6]['couriers']);
        $this->assertSame(0, $stats['daily'][6]['private_customers']);
        $this->assertSame(1, $stats['daily'][3]['businesses']);
        $this->assertSame(0, $stats['daily'][3]['couriers']);
        $this->assertSame(0, $stats['daily'][0]['businesses']);
        $this->assertSame(0, $stats['daily'][0]['couriers']);
    }

    public function test_get_user_stats_is_backoffice_only(): void
    {
        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle(
            'StaffDashboardService',
            'GetUserStats',
            'PLATFORM_API',
            [],
            ['user_id' => 'staff-1', 'roles' => ['admin']],
        );
    }

    public function test_get_user_stats_requires_actor(): void
    {
        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('StaffDashboardService', 'GetUserStats', 'BACKOFFICE', []);
    }

    public function test_grpc_worker_dispatches_get_user_stats_for_backoffice(): void
    {
        $this->userWithRole('delivery_user', '2026-10-23 12:00:00');

        $result = (new GrpcWorker)->handle(
            'StaffDashboardService',
            'GetUserStats',
            'BACKOFFICE',
            [],
            ['user_id' => 'staff-1', 'roles' => ['admin']],
        );

        $this->assertSame(1, $result['total_users']);
        $this->assertSame(0, $result['businesses']);
        $this->assertSame(1, $result['couriers']);
        $this->assertCount(7, $result['daily']);
    }

    private function userWithRole(string $role, string $createdAtJerusalem): User
    {
        $createdAt = CarbonImmutable::parse($createdAtJerusalem, 'Asia/Jerusalem')->utc();
        $user = User::query()->create([
            'name' => $role.' user',
            'email' => $role.'-'.uniqid('', true).'@example.com',
            'status' => 'active',
        ]);
        // created_at is not fillable; pin the signup day after create.
        $user->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->saveQuietly();
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}
