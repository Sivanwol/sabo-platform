<?php

namespace Tests\Feature;

use App\Domain\Files\FileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class FileStorageTest extends TestCase
{
    private FakeDomainClient $domain;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        Cache::flush();

        $this->domain = new FakeDomainClient;
        $this->app->instance(DomainClient::class, $this->domain);
        config()->set('filesystems.uploads_disk', 's3');
    }

    private function storage(): FileStorage
    {
        return new FileStorage($this->domain);
    }

    public function test_upload_writes_the_object_and_registers_the_record(): void
    {
        $record = $this->storage()->upload('bytes', 'uploads', 'public', 'user-1', [], [], 'a.txt', 'text/plain');

        Storage::disk('s3')->assertExists($record['path']);
        $this->assertSame('a.txt', $record['original_name']);
        $this->assertSame('public', $record['visibility']);
        $this->assertIsArray(Cache::get('files:public:'.$record['id']));
        $this->assertNotNull($this->domain->records[$record['id']]['public_url_expires_at']);
    }

    public function test_uploaded_file_uses_client_name_and_mime(): void
    {
        $file = UploadedFile::fake()->image('photo.png', 10, 10);

        $record = $this->storage()->upload($file, 'uploads', 'private', 'user-1');

        $this->assertSame('photo.png', $record['original_name']);
        $this->assertStringContainsString('uploads/', $record['path']);
    }

    public function test_url_reuses_the_cached_public_url(): void
    {
        $record = $this->storage()->upload('bytes', 'uploads', 'public');

        $first = $this->storage()->url($record['id']);
        $second = $this->storage()->url($record['id']);

        $this->assertSame($first, $second);
    }

    public function test_url_for_private_files_is_short_lived(): void
    {
        $record = $this->storage()->upload('bytes', 'uploads', 'private', 'user-1');

        $url = $this->storage()->url($record['id']);

        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);
    }

    public function test_delete_removes_the_object_and_the_record(): void
    {
        $record = $this->storage()->upload('bytes', 'uploads', 'private', 'user-1');

        $this->storage()->delete($record['id']);

        Storage::disk('s3')->assertMissing($record['path']);
        $this->assertArrayNotHasKey($record['id'], $this->domain->records);
    }

    public function test_delete_folder_removes_objects_and_records(): void
    {
        $a = $this->storage()->upload('a', 'folder', 'private');
        $b = $this->storage()->upload('b', 'folder/deep', 'private');
        $c = $this->storage()->upload('c', 'other', 'private');

        $count = $this->storage()->deleteFolder('folder');

        $this->assertSame(2, $count);
        Storage::disk('s3')->assertMissing($a['path']);
        Storage::disk('s3')->assertMissing($b['path']);
        Storage::disk('s3')->assertExists($c['path']);
    }

    public function test_move_copies_the_object_and_rewrites_the_record(): void
    {
        $record = $this->storage()->upload('bytes', 'uploads', 'public');
        $newPath = 'moved/'.$record['original_name'];

        $moved = $this->storage()->move($record['id'], $newPath);

        Storage::disk('s3')->assertMissing($record['path']);
        Storage::disk('s3')->assertExists($newPath);
        $this->assertSame($newPath, $moved['path']);
        $this->assertIsArray(Cache::get('files:public:'.$record['id']));
    }

    public function test_move_folder_moves_everything_under_the_prefix(): void
    {
        $a = $this->storage()->upload('a', 'from', 'private');
        $b = $this->storage()->upload('b', 'from/deep', 'private');

        $count = $this->storage()->moveFolder('from', 'to');

        $this->assertSame(2, $count);
        Storage::disk('s3')->assertMissing($a['path']);
        Storage::disk('s3')->assertExists('to/'.basename($a['path']));
        Storage::disk('s3')->assertExists('to/deep/'.basename($b['path']));
        $this->assertSame('to/deep/'.basename($b['path']), $this->domain->records[$b['id']]['path']);
    }

    public function test_refresh_renews_only_files_near_expiry(): void
    {
        $expiring = $this->domain->addRecord('public/soon.txt', 'public', now()->addDay()->getTimestamp());
        $this->domain->addRecord('public/later.txt', 'public', now()->addDays(20)->getTimestamp());
        $this->domain->addRecord('private/secret.txt', 'private', null);
        Storage::disk('s3')->put('public/soon.txt', 'x');
        Storage::disk('s3')->put('public/later.txt', 'x');
        Storage::disk('s3')->put('private/secret.txt', 'x');

        $renewed = $this->storage()->refreshExpiringPublicUrls();

        $this->assertSame(1, $renewed);
        $this->assertGreaterThan(now()->addDays(29)->getTimestamp(), $this->domain->records[$expiring]['public_url_expires_at']);
        $this->assertIsArray(Cache::get('files:public:'.$expiring));
    }

    public function test_signed_route_streams_a_public_file(): void
    {
        $record = $this->storage()->upload('hello', 'uploads', 'public');

        $url = URL::temporarySignedRoute('files.show', now()->addHour(), ['file' => $record['id']]);

        $response = $this->get($url);
        $response->assertOk();
        $this->assertSame('hello', $response->streamedContent());
    }

    public function test_signed_route_rejects_a_tampered_signature(): void
    {
        $record = $this->storage()->upload('hello', 'uploads', 'public');

        $response = $this->get('/files/'.$record['id'].'?signature=bad');

        $response->assertForbidden();
    }

    public function test_signed_route_denies_a_user_the_domain_rejects(): void
    {
        $record = $this->storage()->upload('hello', 'uploads', 'private', 'owner-1');
        $this->domain->denyUserIds[] = 'stranger-1';

        $url = URL::temporarySignedRoute('files.show', now()->addHour(), ['file' => $record['id']]);

        $this->get($url, ['X-User-Id' => 'stranger-1'])->assertForbidden();
        $this->get($url, ['X-User-Id' => 'owner-1'])->assertOk();
    }
}

class FakeDomainClient extends DomainClient
{
    /** @var array<string, array<string, mixed>> */
    public array $records = [];

    /** @var list<string> */
    public array $denyUserIds = [];

    private int $sequence = 0;

    public function __construct()
    {
        parent::__construct('fake:1');
    }

    public function addRecord(string $path, string $visibility, ?int $expiresAt): string
    {
        $id = 'file-'.(++$this->sequence).'-test';
        $this->records[$id] = [
            'id' => $id,
            'path' => $path,
            'original_name' => basename($path),
            'mime' => 'text/plain',
            'size' => 1,
            'visibility' => $visibility,
            'owner_id' => null,
            'allowed_user_ids' => [],
            'audiences' => [],
            'public_url_expires_at' => $expiresAt,
        ];

        return $id;
    }

    public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
    {
        return match ($rpc) {
            'RegisterFile' => $this->register($payload),
            'GetFile' => $this->records[$payload['id']] ?? throw new NotFound,
            'AuthorizeFileView' => ['allowed' => $this->authorize($payload)],
            'MoveFile' => $this->moveFile($payload),
            'MoveFolder' => $this->moveFolder($payload),
            'DeleteFile' => $this->deleteFile($payload),
            'DeleteFolder' => $this->deleteFolder($payload),
            'ListExpiringPublicFiles' => ['files' => $this->expiring((int) ($payload['renew_before_days'] ?? 3))],
            'MarkPublicUrlRenewed' => $this->markRenewed($payload),
            default => [],
        };
    }

    /** @param array<string, mixed> $payload */
    private function register(array $payload): array
    {
        $id = 'file-'.(++$this->sequence).'-'.bin2hex(random_bytes(4));
        $this->records[$id] = [
            'id' => $id,
            'path' => $payload['path'],
            'original_name' => $payload['original_name'],
            'mime' => $payload['mime'],
            'size' => $payload['size'],
            'visibility' => $payload['visibility'],
            'owner_id' => $payload['owner_id'] ?? null,
            'allowed_user_ids' => $payload['allowed_user_ids'] ?? [],
            'audiences' => $payload['audiences'] ?? [],
            'public_url_expires_at' => $payload['public_url_expires_at'] ?? null,
        ];

        return $this->records[$id];
    }

    /** @param array<string, mixed> $payload */
    private function authorize(array $payload): bool
    {
        $file = $this->records[$payload['file_id']] ?? null;
        if ($file === null) {
            return false;
        }
        if ($file['visibility'] === 'public') {
            return true;
        }

        $userId = (string) ($payload['user_id'] ?? '');

        return $userId !== '' && ! in_array($userId, $this->denyUserIds, true);
    }

    /** @param array<string, mixed> $payload */
    private function moveFile(array $payload): array
    {
        $this->records[$payload['id']]['path'] = $payload['new_path'];

        return $this->records[$payload['id']];
    }

    /** @param array<string, mixed> $payload */
    private function moveFolder(array $payload): array
    {
        $count = 0;
        foreach ($this->records as $id => $record) {
            if (str_starts_with($record['path'], $payload['from_prefix'].'/')) {
                $this->records[$id]['path'] = $payload['to_prefix'].substr($record['path'], strlen($payload['from_prefix']));
                $count++;
            }
        }

        return ['count' => $count];
    }

    /** @param array<string, mixed> $payload */
    private function deleteFile(array $payload): array
    {
        unset($this->records[$payload['id']]);

        return ['count' => 1];
    }

    /** @param array<string, mixed> $payload */
    private function deleteFolder(array $payload): array
    {
        $count = 0;
        foreach ($this->records as $id => $record) {
            if (str_starts_with($record['path'], $payload['prefix'].'/')) {
                unset($this->records[$id]);
                $count++;
            }
        }

        return ['count' => $count];
    }

    /** @return list<array<string, mixed>> */
    private function expiring(int $days): array
    {
        $threshold = now()->addDays($days)->getTimestamp();

        return array_values(array_filter(
            $this->records,
            fn (array $record): bool => $record['visibility'] === 'public'
                && ($record['public_url_expires_at'] === null || $record['public_url_expires_at'] <= $threshold),
        ));
    }

    /** @param array<string, mixed> $payload */
    private function markRenewed(array $payload): array
    {
        $this->records[$payload['id']]['public_url_expires_at'] = $payload['expires_at'];

        return $this->records[$payload['id']];
    }
}
