<?php

namespace App\Http\Controllers;

use App\Domain\Files\FileStorage;
use App\Support\RespondsWithEnvelope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Sabo\Contracts\ServiceCode;

/**
 * Authenticated uploads for the platform apps.
 */
final class FileUploadController
{
    public function store(Request $request, FileStorage $storage): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:20480'],
            'folder' => ['required', 'string', 'max:255'],
            'visibility' => ['required', 'in:public,private,audience'],
            'allowed_user_ids' => ['array'],
            'allowed_user_ids.*' => ['string'],
            'audiences' => ['array'],
            'audiences.*' => ['in:business,courier'],
        ]);

        $record = $storage->upload(
            $validated['file'],
            trim((string) $validated['folder'], '/'),
            (string) $validated['visibility'],
            $request->header('X-User-Id'),
            array_map('strval', (array) ($validated['allowed_user_ids'] ?? [])),
            array_map('strval', (array) ($validated['audiences'] ?? [])),
        );

        return RespondsWithEnvelope::json(ServiceCode::FilesStore, [
            'id' => $record['id'],
            'path' => $record['path'],
            'url' => $storage->url((string) $record['id']),
        ]);
    }
}
