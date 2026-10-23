<?php

namespace Tests\Feature;

use App\Grpc\GrpcWorker;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffResourceHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['cities', 'model_has_roles', 'roles', 'users', 'activity_log'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('status', 25)->default('active');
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

    public function test_list_paginates_searches_and_sorts(): void
    {
        $admin = $this->staff('admin');
        foreach (['Haifa', 'Eilat', 'Tel Aviv', 'Ashdod', 'Acre'] as $name) {
            City::query()->create(['name' => $name]);
        }

        $page = $this->rpc('List', ['resource' => 'cities', 'page' => 2, 'records_per_page' => 2, 'sort_column' => 'name', 'sort_direction' => 'asc'], $admin, ['admin']);
        $this->assertSame(5, $page['total']);
        $this->assertSame(2, $page['current_page']);
        $this->assertSame(3, $page['last_page']);
        $this->assertSame(['Eilat', 'Haifa'], array_column($page['data'], 'name'));

        $found = $this->rpc('List', ['resource' => 'cities', 'search' => 'tel', 'sort_column' => 'password'], $admin, ['admin']);
        $this->assertSame(['Tel Aviv'], array_column($found['data'], 'name'));
    }

    public function test_operator_can_read_but_not_mutate(): void
    {
        $operator = $this->staff('operator');
        $city = City::query()->create(['name' => 'Haifa']);

        $this->assertSame('Haifa', $this->rpc('Get', ['resource' => 'cities', 'id' => (string) $city->id], $operator, ['operator'])['data']['name']);

        foreach ([
            ['Save', ['resource' => 'cities', 'data' => ['name' => 'Eilat']]],
            ['Delete', ['resource' => 'cities', 'id' => (string) $city->id]],
        ] as [$rpc, $payload]) {
            try {
                $this->rpc($rpc, $payload, $operator, ['operator']);
                $this->fail("operator must not {$rpc}");
            } catch (Forbidden) {
                // expected
            }
        }
        $this->assertSame(1, City::query()->count());
    }

    public function test_admin_saves_and_deletes_with_activity_log(): void
    {
        $admin = $this->staff('admin');

        $saved = $this->rpc('Save', ['resource' => 'cities', 'data' => ['name' => 'Haifa', 'id' => 99]], $admin, ['admin']);
        $this->assertNotSame('99', $saved['data']['id']);
        $this->assertDatabaseHas('activity_log', ['description' => 'staff.resource.saved', 'causer_id' => $admin->id]);

        $this->assertTrue($this->rpc('Delete', ['resource' => 'cities', 'id' => $saved['data']['id']], $admin, ['admin'])['deleted']);
        $this->assertSame(0, City::query()->count());
    }

    public function test_wrong_caller_is_denied(): void
    {
        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('StaffResourceService', 'List', 'PLATFORM_API', ['resource' => 'cities'], ['user_id' => 'x', 'roles' => ['admin']]);
    }

    public function test_missing_actor_is_denied(): void
    {
        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('StaffResourceService', 'List', 'BACKOFFICE', ['resource' => 'cities']);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $roles
     * @return array<string, mixed>
     */
    private function rpc(string $rpc, array $payload, User $actor, array $roles): array
    {
        return (new GrpcWorker)->handle('StaffResourceService', $rpc, 'BACKOFFICE', $payload, ['user_id' => (string) $actor->id, 'roles' => $roles]);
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
