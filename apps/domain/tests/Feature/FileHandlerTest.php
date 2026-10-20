<?php

namespace Tests\Feature;

use App\Grpc\FileHandler;
use App\Grpc\GrpcWorker;
use App\Models\StoredFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;
use Tests\TestCase;

class FileHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['stored_file_user', 'stored_files', 'model_has_roles', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('email')->unique();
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
            $table->string('model_id');
        });
        Schema::create('stored_files', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->string('visibility');
            $table->json('audiences')->nullable();
            $table->string('owner_id')->nullable();
            $table->timestamp('public_url_expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('stored_file_user', function (Blueprint $table): void {
            $table->string('stored_file_id');
            $table->string('user_id');
        });

        config()->set('files.user_model', FileTestUser::class);
    }

    private function userWithRole(string $role): FileTestUser
    {
        $user = new FileTestUser;
        $user->id = (string) str()->uuid();
        $user->email = $role.'-'.$user->id.'@example.com';
        $user->save();

        $roleId = DB::table('roles')->insertGetId(['name' => $role, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_type' => FileTestUser::class, 'model_id' => $user->id]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function files(): FileHandler
    {
        return new FileHandler;
    }

    public function test_register_and_get_round_trip(): void
    {
        $owner = $this->userWithRole('advertiser_user');

        $file = $this->files()->register([
            'path' => "{$owner->id}/profile/avatar.png",
            'original_name' => 'avatar.png',
            'mime' => 'image/png',
            'size' => 12,
            'visibility' => 'private',
            'owner_id' => $owner->id,
            'allowed_user_ids' => [],
            'audiences' => [],
        ]);

        $this->assertSame('private', $file['visibility']);

        $read = $this->files()->get(['id' => $file['id']]);
        $this->assertSame('avatar.png', $read['original_name']);
    }

    public function test_staff_always_allowed(): void
    {
        $staff = $this->userWithRole('admin');
        $owner = $this->userWithRole('advertiser_user');
        $file = StoredFile::factory()->private()->create(['owner_id' => $owner->id]);

        $result = $this->files()->authorizeView(['file_id' => $file->id, 'user_id' => $staff->id]);

        $this->assertTrue($result['allowed']);
    }

    public function test_private_allows_owner_and_assigned_users_only(): void
    {
        $owner = $this->userWithRole('advertiser_user');
        $assigned = $this->userWithRole('advertiser_user');
        $stranger = $this->userWithRole('advertiser_user');

        $file = StoredFile::factory()->private()->create(['owner_id' => $owner->id]);
        $file->allowedUsers()->sync([$assigned->id]);

        $allowed = fn (string $userId): bool => $this->files()->authorizeView([
            'file_id' => $file->id,
            'user_id' => $userId,
        ])['allowed'];

        $this->assertTrue($allowed($owner->id));
        $this->assertTrue($allowed($assigned->id));
        $this->assertFalse($allowed($stranger->id));
        $this->assertFalse($allowed(''));
    }

    public function test_audience_files_match_roles(): void
    {
        $courier = $this->userWithRole('delivery_user');
        $business = $this->userWithRole('advertiser_user');

        $courierFile = StoredFile::factory()->audience(['courier'])->create();
        $bothFile = StoredFile::factory()->audience(['courier', 'business'])->create();

        $allowed = fn (string $fileId, string $userId): bool => $this->files()->authorizeView([
            'file_id' => $fileId,
            'user_id' => $userId,
        ])['allowed'];

        $this->assertTrue($allowed($courierFile->id, $courier->id));
        $this->assertFalse($allowed($courierFile->id, $business->id));
        $this->assertTrue($allowed($bothFile->id, $courier->id));
        $this->assertTrue($allowed($bothFile->id, $business->id));
    }

    public function test_public_files_allow_guests(): void
    {
        $file = StoredFile::factory()->create();

        $result = $this->files()->authorizeView(['file_id' => $file->id, 'user_id' => '']);

        $this->assertTrue($result['allowed']);
    }

    public function test_move_file_rewrites_the_path(): void
    {
        $file = StoredFile::factory()->create(['path' => 'a/b/c.png']);

        $moved = $this->files()->move(['id' => $file->id, 'new_path' => 'x/y/c.png']);

        $this->assertSame('x/y/c.png', $moved['path']);
    }

    public function test_move_folder_rewrites_every_path_under_the_prefix(): void
    {
        StoredFile::factory()->create(['path' => 'old/one.png']);
        StoredFile::factory()->create(['path' => 'old/deep/two.png']);
        StoredFile::factory()->create(['path' => 'other/three.png']);

        $result = $this->files()->moveFolder(['from_prefix' => 'old', 'to_prefix' => 'new']);

        $this->assertSame(2, $result['count']);
        $this->assertSame(1, StoredFile::query()->where('path', 'new/one.png')->count());
        $this->assertSame(1, StoredFile::query()->where('path', 'new/deep/two.png')->count());
        $this->assertSame(1, StoredFile::query()->where('path', 'other/three.png')->count());
    }

    public function test_delete_folder_removes_records_and_allow_rows(): void
    {
        $owner = $this->userWithRole('advertiser_user');
        $inFolder = StoredFile::factory()->private()->create(['path' => 'gone/a.png', 'owner_id' => $owner->id]);
        $inFolder->allowedUsers()->sync([$owner->id]);
        StoredFile::factory()->create(['path' => 'kept/b.png']);

        $result = $this->files()->deleteFolder(['prefix' => 'gone']);

        $this->assertSame(1, $result['count']);
        $this->assertSame(0, DB::table('stored_file_user')->count());
        $this->assertSame(1, StoredFile::query()->count());
    }

    public function test_list_expiring_public_files_and_mark_renewed(): void
    {
        $expiring = StoredFile::factory()->create(['public_url_expires_at' => now()->addDay()]);
        $fresh = StoredFile::factory()->create(['public_url_expires_at' => now()->addDays(20)]);
        StoredFile::factory()->private()->create();

        $listed = $this->files()->listExpiringPublic(['renew_before_days' => 3]);

        $ids = array_column($listed['files'], 'id');
        $this->assertContains($expiring->id, $ids);
        $this->assertNotContains($fresh->id, $ids);

        $renewed = $this->files()->markRenewed([
            'id' => $expiring->id,
            'expires_at' => now()->addDays(30)->getTimestamp(),
        ]);

        $this->assertGreaterThan(now()->addDays(29)->getTimestamp(), $renewed['public_url_expires_at']);
    }

    public function test_worker_dispatches_file_rpcs(): void
    {
        $owner = $this->userWithRole('advertiser_user');

        $file = (new GrpcWorker)->handle('FileService', 'RegisterFile', 'PLATFORM_API', [
            'path' => 'uploads/x.png',
            'original_name' => 'x.png',
            'mime' => 'image/png',
            'size' => 1,
            'visibility' => 'private',
            'owner_id' => $owner->id,
        ]);

        $this->assertSame('uploads/x.png', $file['path']);
    }
}

/**
 * A minimal user model for the file tests. The app's User pulls in traits
 * from packages that are not installed here.
 */
class FileTestUser extends Model
{
    use HasRoles;

    protected $table = 'users';

    protected $guarded = [];

    public $incrementing = false;

    protected $keyType = 'string';

    public function isStaff(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'operator']);
    }

    public function isAdvertiserUser(): bool
    {
        return $this->hasRole('advertiser_user');
    }

    public function isDeliveryUser(): bool
    {
        return $this->hasAnyRole(['delivery_user', 'courier']);
    }
}
