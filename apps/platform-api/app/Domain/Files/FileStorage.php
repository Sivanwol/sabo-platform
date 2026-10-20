<?php

namespace App\Domain\Files;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;

/**
 * The only code that touches the bucket. Records live in domain; every
 * mutation here calls the matching FileService RPC so both stay in sync.
 */
final class FileStorage
{
    public function __construct(private readonly DomainClient $domain) {}

    /**
     * Store one file and register it on the domain.
     *
     * @param  list<string>  $allowedUserIds
     * @param  list<string>  $audiences  ('business', 'courier')
     * @return array<string, mixed> The stored file record.
     */
    public function upload(
        UploadedFile|string $contents,
        string $folder,
        string $visibility = 'private',
        ?string $ownerId = null,
        array $allowedUserIds = [],
        array $audiences = [],
        ?string $originalName = null,
        ?string $mime = null,
    ): array {
        $folder = trim($folder, '/');
        if ($folder === '') {
            throw new ProviderFailed('a folder is required');
        }

        if ($contents instanceof UploadedFile) {
            $name = $originalName ?? $contents->getClientOriginalName();
            $mime = $mime ?? ($contents->getMimeType() ?: 'application/octet-stream');
            $bytes = (string) file_get_contents($contents->getRealPath());
        } else {
            $name = $originalName ?? 'file';
            $mime = $mime ?? 'application/octet-stream';
            $bytes = $contents;
        }

        $path = $folder.'/'.$this->uniqueName($name);
        $this->disk()->put($path, $bytes);

        $record = $this->domain->call('FileService', 'RegisterFile', $this->caller(), [
            'path' => $path,
            'original_name' => $name,
            'mime' => $mime,
            'size' => strlen($bytes),
            'visibility' => $visibility,
            'owner_id' => $ownerId,
            'allowed_user_ids' => $allowedUserIds,
            'audiences' => $audiences,
        ]);

        if ($visibility === 'public') {
            $this->renewPublicUrl($record);
        }

        return $record;
    }

    /**
     * A signed URL for one file. Public files reuse the cached URL.
     */
    public function url(string $id): string
    {
        $cached = Cache::get($this->cacheKey($id));
        if (is_array($cached) && is_string($cached['url'] ?? null)) {
            return $cached['url'];
        }

        $file = $this->get($id);

        if ($file['visibility'] === 'public') {
            return $this->renewPublicUrl($file);
        }

        return URL::temporarySignedRoute(
            'files.show',
            now()->addMinutes((int) config('filesystems.signed_urls.private_ttl_minutes', 60)),
            ['file' => $id],
        );
    }

    /**
     * The record for one file.
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->domain->call('FileService', 'GetFile', $this->caller(), ['id' => $id]);
    }

    /**
     * Delete one file: bucket object, then record.
     */
    public function delete(string $id): void
    {
        $file = $this->get($id);
        $this->disk()->delete($file['path']);
        $this->domain->call('FileService', 'DeleteFile', $this->caller(), ['id' => $id]);
        Cache::forget($this->cacheKey($id));
    }

    /**
     * Delete a folder: every object under the prefix, then every record.
     */
    public function deleteFolder(string $prefix): int
    {
        $prefix = trim($prefix, '/');
        if ($prefix === '') {
            throw new ProviderFailed('a folder prefix is required');
        }

        $this->disk()->deleteDirectory($prefix);
        $result = $this->domain->call('FileService', 'DeleteFolder', $this->caller(), ['prefix' => $prefix]);

        return (int) ($result['count'] ?? 0);
    }

    /**
     * Move one file: bucket copy+delete, then the record path.
     *
     * @return array<string, mixed>
     */
    public function move(string $id, string $newPath): array
    {
        $file = $this->get($id);
        $newPath = trim($newPath, '/');

        $this->disk()->copy($file['path'], $newPath);
        $this->disk()->delete($file['path']);

        $record = $this->domain->call('FileService', 'MoveFile', $this->caller(), [
            'id' => $id,
            'new_path' => $newPath,
        ]);

        if (($record['visibility'] ?? null) === 'public') {
            $this->renewPublicUrl($record);
        }

        return $record;
    }

    /**
     * Move a folder: every object under the prefix, then every record path.
     */
    public function moveFolder(string $from, string $to): int
    {
        $from = trim($from, '/');
        $to = trim($to, '/');
        if ($from === '' || $to === '' || $from === $to) {
            throw new ProviderFailed('folder prefixes must differ and be non-empty');
        }

        foreach ($this->disk()->allFiles($from) as $path) {
            $target = $to.substr($path, strlen($from));
            $this->disk()->copy($path, $target);
            $this->disk()->delete($path);
        }

        $result = $this->domain->call('FileService', 'MoveFolder', $this->caller(), [
            'from_prefix' => $from,
            'to_prefix' => $to,
        ]);

        return (int) ($result['count'] ?? 0);
    }

    /**
     * Renew public signed URLs that are missing or near expiry. Runs daily.
     *
     * @return int Number of URLs renewed.
     */
    public function refreshExpiringPublicUrls(): int
    {
        $result = $this->domain->call('FileService', 'ListExpiringPublicFiles', $this->caller(), [
            'renew_before_days' => (int) config('filesystems.signed_urls.renew_before_days', 3),
        ]);

        $renewed = 0;
        foreach ((array) ($result['files'] ?? []) as $file) {
            $this->renewPublicUrl($file);
            $renewed++;
        }

        return $renewed;
    }

    /**
     * Read the bucket object for the signed route.
     *
     * @return array{path: string, mime: string, name: string}
     */
    public function describeForDownload(array $file): array
    {
        return [
            'path' => (string) $file['path'],
            'mime' => (string) ($file['mime'] ?? 'application/octet-stream'),
            'name' => (string) ($file['original_name'] ?? basename((string) $file['path'])),
        ];
    }

    public function disk(): Filesystem
    {
        return Storage::disk((string) config('filesystems.uploads_disk', 's3'));
    }

    /**
     * Whether one user may view one file (domain is the authority).
     */
    public function canView(string $id, ?string $userId): bool
    {
        $result = $this->domain->call('FileService', 'AuthorizeFileView', $this->caller(), [
            'file_id' => $id,
            'user_id' => $userId ?? '',
        ]);

        return (bool) ($result['allowed'] ?? false);
    }

    /**
     * Sign a fresh one-month URL and cache the payload in Redis.
     *
     * @param  array<string, mixed>  $file
     */
    private function renewPublicUrl(array $file): string
    {
        $expiresAt = now()->addDays((int) config('filesystems.signed_urls.public_ttl_days', 30));

        $url = URL::temporarySignedRoute('files.show', $expiresAt, ['file' => $file['id']]);

        Cache::put($this->cacheKey((string) $file['id']), [
            'url' => $url,
            'expires_at' => $expiresAt->getTimestamp(),
            'path' => $file['path'],
            'mime' => $file['mime'] ?? null,
            'size' => $file['size'] ?? null,
        ], $expiresAt);

        $this->domain->call('FileService', 'MarkPublicUrlRenewed', $this->caller(), [
            'id' => $file['id'],
            'expires_at' => $expiresAt->getTimestamp(),
        ]);

        return $url;
    }

    private function cacheKey(string $id): string
    {
        return "files:public:{$id}";
    }

    private function uniqueName(string $originalName): string
    {
        $base = pathinfo($originalName, PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', $base) ?: 'file';
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);

        return $base.'-'.bin2hex(random_bytes(8)).($extension !== '' ? '.'.$extension : '');
    }

    /**
     * Scheduler and worker containers call as PLATFORM_WORKER.
     */
    private function caller(): string
    {
        return app()->runningUnitTests() || ! defined('STDIN') ? 'PLATFORM_WORKER' : 'PLATFORM_API';
    }
}
