<?php

namespace App\Grpc;

use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\ProcessLog;

/**
 * File records, allow lists, and view decisions. Bytes never pass through here.
 */
final class FileHandler
{
    private const VISIBILITIES = ['public', 'private', 'audience'];

    private const AUDIENCES = ['business', 'courier'];

    public function __construct(
        private readonly ProcessLog $log = new ProcessLog,
        private readonly LockedWrite $writes = new LockedWrite,
    ) {}

    /**
     * Create the record for one uploaded object.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function register(array $payload): array
    {
        $path = trim((string) ($payload['path'] ?? ''));
        $visibility = (string) ($payload['visibility'] ?? '');
        $audiences = array_values(array_intersect(self::AUDIENCES, (array) ($payload['audiences'] ?? [])));

        $errors = [];
        if ($path === '') {
            $errors[] = ['code' => 'required', 'message' => 'path is required', 'field' => 'path'];
        }
        if (! in_array($visibility, self::VISIBILITIES, true)) {
            $errors[] = ['code' => 'invalid', 'message' => 'visibility must be public, private, or audience', 'field' => 'visibility'];
        }
        if ($visibility === 'audience' && $audiences === []) {
            $errors[] = ['code' => 'required', 'message' => 'audience files need at least one audience', 'field' => 'audiences'];
        }
        if ($errors !== []) {
            throw new ValidationFailed(errors: $errors);
        }

        /** @var StoredFile $file */
        $file = $this->writes->run(function () use ($payload, $path, $visibility, $audiences): StoredFile {
            return DB::transaction(function () use ($payload, $path, $visibility, $audiences): StoredFile {
                $file = StoredFile::query()->firstOrNew(['path' => $path]);
                if (! $file->exists) {
                    $file->id = (string) Str::ulid();
                }
                $file->fill(
                    [
                        'original_name' => (string) ($payload['original_name'] ?? basename($path)),
                        'mime' => (string) ($payload['mime'] ?? 'application/octet-stream'),
                        'size' => (int) ($payload['size'] ?? 0),
                        'visibility' => $visibility,
                        'audiences' => $visibility === 'audience' ? $audiences : null,
                        'owner_id' => filled($payload['owner_id'] ?? null) ? (string) $payload['owner_id'] : null,
                        'public_url_expires_at' => isset($payload['public_url_expires_at']) ? now()->setTimestamp((int) $payload['public_url_expires_at']) : null,
                    ]
                );
                $file->save();
                $file->allowedUsers()->sync(array_map('strval', (array) ($payload['allowed_user_ids'] ?? [])));

                return $file->fresh(['allowedUsers']) ?? $file;
            });
        });

        return $this->present($file);
    }

    /**
     * Read one record.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function get(array $payload): array
    {
        return $this->present($this->find((string) ($payload['id'] ?? '')));
    }

    /**
     * Whether one user may view one file.
     *
     * @param  array<string, mixed>  $payload
     * @return array{allowed: bool}
     */
    public function authorizeView(array $payload): array
    {
        $file = $this->find((string) ($payload['file_id'] ?? ''));
        $userId = (string) ($payload['user_id'] ?? '');

        if ($file->visibility === 'public') {
            return ['allowed' => true];
        }

        if ($userId === '') {
            return ['allowed' => false];
        }

        $userModel = config('files.user_model', User::class);
        $user = $userModel::query()->find($userId);
        if ($user === null) {
            return ['allowed' => false];
        }

        if ($user->isStaff()) {
            return ['allowed' => true];
        }

        if ($file->visibility === 'private') {
            $allowed = $file->owner_id === $userId
                || $file->allowedUsers()->where('users.id', $userId)->exists();

            return ['allowed' => $allowed];
        }

        $audiences = (array) ($file->audiences ?? []);
        $allowed = (in_array('business', $audiences, true) && $user->isAdvertiserUser())
            || (in_array('courier', $audiences, true) && $user->isDeliveryUser());

        return ['allowed' => $allowed];
    }

    /**
     * Rewrite one path after the bucket move.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function move(array $payload): array
    {
        $file = $this->find((string) ($payload['id'] ?? ''));
        $newPath = trim((string) ($payload['new_path'] ?? ''));

        if ($newPath === '') {
            throw new ValidationFailed(errors: [['code' => 'required', 'message' => 'new_path is required', 'field' => 'new_path']]);
        }

        $this->writes->run(fn () => $file->update(['path' => $newPath]));

        return $this->present($file->fresh(['allowedUsers']) ?? $file);
    }

    /**
     * Rewrite every path under a folder prefix.
     *
     * @param  array<string, mixed>  $payload
     * @return array{count: int}
     */
    public function moveFolder(array $payload): array
    {
        $from = trim((string) ($payload['from_prefix'] ?? ''), '/');
        $to = trim((string) ($payload['to_prefix'] ?? ''), '/');

        if ($from === '' || $to === '' || $from === $to) {
            throw new ValidationFailed(errors: [['code' => 'invalid', 'message' => 'folder prefixes must differ and be non-empty']]);
        }

        $count = $this->writes->run(fn (): int => DB::transaction(function () use ($from, $to): int {
            $count = 0;
            StoredFile::query()->where('path', 'like', $from.'/%')->each(function (StoredFile $file) use ($from, $to, &$count): void {
                $file->update(['path' => $to.Str::after($file->path, $from)]);
                $count++;
            });

            return $count;
        }));

        return ['count' => $count];
    }

    /**
     * Remove one record.
     *
     * @param  array<string, mixed>  $payload
     * @return array{count: int}
     */
    public function deleteFile(array $payload): array
    {
        $file = StoredFile::query()->find((string) ($payload['id'] ?? ''));

        if ($file === null) {
            return ['count' => 0];
        }

        $this->writes->run(fn () => DB::transaction(function () use ($file): bool {
            $file->allowedUsers()->detach();

            return (bool) $file->delete();
        }));

        return ['count' => 1];
    }

    /**
     * Remove every record under a folder prefix.
     *
     * @param  array<string, mixed>  $payload
     * @return array{count: int}
     */
    public function deleteFolder(array $payload): array
    {
        $prefix = trim((string) ($payload['prefix'] ?? ''), '/');

        if ($prefix === '') {
            throw new ValidationFailed(errors: [['code' => 'required', 'message' => 'prefix is required', 'field' => 'prefix']]);
        }

        $count = $this->writes->run(fn (): int => DB::transaction(function () use ($prefix): int {
            $ids = StoredFile::query()->where('path', 'like', $prefix.'/%')->pluck('id');
            if ($ids->isEmpty()) {
                return 0;
            }
            DB::table('stored_file_user')->whereIn('stored_file_id', $ids)->delete();

            return StoredFile::query()->whereIn('id', $ids)->delete();
        }));

        return ['count' => $count];
    }

    /**
     * Public files whose signed URL is missing or near expiry.
     *
     * @param  array<string, mixed>  $payload
     * @return array{files: list<array<string, mixed>>}
     */
    public function listExpiringPublic(array $payload): array
    {
        $days = max(1, (int) ($payload['renew_before_days'] ?? 3));

        $files = StoredFile::query()
            ->where('visibility', 'public')
            ->where(fn ($query) => $query->whereNull('public_url_expires_at')->orWhere('public_url_expires_at', '<=', now()->addDays($days)))
            ->get();

        return ['files' => $files->map(fn (StoredFile $file): array => $this->present($file))->all()];
    }

    /**
     * Store the renewed signed URL expiry.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function markRenewed(array $payload): array
    {
        $file = $this->find((string) ($payload['id'] ?? ''));
        $this->writes->run(fn () => $file->update(['public_url_expires_at' => now()->setTimestamp((int) ($payload['expires_at'] ?? 0))]));

        return $this->present($file->fresh() ?? $file);
    }

    private function find(string $id): StoredFile
    {
        $file = StoredFile::query()->with('allowedUsers:id')->find($id);

        if ($file === null) {
            throw new NotFound;
        }

        return $file;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(StoredFile $file): array
    {
        $file->loadMissing('allowedUsers:id');

        return [
            'id' => $file->id,
            'path' => $file->path,
            'original_name' => $file->original_name,
            'mime' => $file->mime,
            'size' => $file->size,
            'visibility' => $file->visibility,
            'audiences' => array_values((array) ($file->audiences ?? [])),
            'owner_id' => $file->owner_id,
            'allowed_user_ids' => $file->allowedUsers->pluck('id')->map('strval')->all(),
            'public_url_expires_at' => $file->public_url_expires_at?->getTimestamp(),
        ];
    }
}
