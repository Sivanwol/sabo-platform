<?php

namespace App\Http\Controllers;

use App\Domain\Files\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves files from the private bucket. The bucket is never exposed directly;
 * every URL is an app-signed route that lands here.
 */
final class FileController
{
    /**
     * Validate the signature, authorize, then stream the object.
     *
     * ponytail: streams through PHP instead of a presigned bucket URL, so the
     * MinIO host never needs to match the browser's. Ceiling: bytes flow
     * through the app. Upgrade path: redirect to presigned URLs built against
     * the public bucket endpoint.
     */
    public function show(Request $request, string $file, FileStorage $storage): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            throw new PermissionDenied;
        }

        $userId = $request->header('X-User-Id');

        if (! $storage->canView($file, $userId !== null && $userId !== '' ? (string) $userId : null)) {
            throw new PermissionDenied;
        }

        try {
            $record = $storage->get($file);
        } catch (NotFound) {
            abort(404);
        }

        $meta = $storage->describeForDownload($record);
        $disk = Storage::disk((string) config('filesystems.uploads_disk', 's3'));

        if (! $disk->exists($meta['path'])) {
            abort(404);
        }

        $public = ($record['visibility'] ?? null) === 'public';

        return response()->streamDownload(
            function () use ($disk, $meta): void {
                $stream = $disk->readStream($meta['path']);
                if (is_resource($stream)) {
                    fpassthru($stream);
                    fclose($stream);
                }
            },
            $meta['name'],
            [
                'Content-Type' => $meta['mime'],
                'Cache-Control' => $public ? 'public, max-age=604800, immutable' : 'private, no-store',
            ],
        );
    }
}
