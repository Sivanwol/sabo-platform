<?php

namespace App\Grpc;

use Illuminate\Http\UploadedFile;
use Sabo\Contracts\Exceptions\ProviderFailed;

/**
 * Sends uploads to platform-api over the internal gRPC link. Backoffice never
 * holds bucket credentials.
 */
final class FileUploadGateway
{
    public function __construct(private readonly ?string $address = null) {}

    /**
     * Upload one file and return the stored file record.
     *
     * @param  list<string>  $allowedUserIds
     * @param  list<string>  $audiences
     * @return array<string, mixed>
     */
    public function upload(
        UploadedFile $file,
        string $folder,
        string $visibility = 'private',
        array $allowedUserIds = [],
        array $audiences = [],
    ): array {
        return $this->call([
            'folder' => $folder,
            'visibility' => $visibility,
            'allowed_user_ids' => $allowedUserIds,
            'audiences' => $audiences,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'contents_base64' => base64_encode((string) file_get_contents($file->getRealPath())),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function call(array $payload): array
    {
        [$host, $port] = array_pad(explode(':', $this->address ?? (string) (getenv('PLATFORM_API_GRPC_ADDR') ?: 'platform-api:9002'), 2), 2, '9002');

        $socket = @stream_socket_client(sprintf('tcp://%s:%d', $host, (int) $port), $errno, $errstr, 5);
        if ($socket === false) {
            throw new ProviderFailed("platform-api unreachable: {$errstr} ({$errno})");
        }

        fwrite($socket, (string) json_encode([
            'service' => 'FileService',
            'rpc' => 'UploadFile',
            'caller' => 'BACKOFFICE',
            'payload' => $payload,
        ])."\n");

        $line = fgets($socket);
        fclose($socket);

        $decoded = $line === false ? null : json_decode($line, true);
        if (! is_array($decoded) || ($decoded['ok'] ?? false) !== true) {
            throw new ProviderFailed(is_array($decoded) ? (string) ($decoded['error'] ?? 'upload failed') : 'upload failed');
        }

        return is_array($decoded['result'] ?? null) ? $decoded['result'] : [];
    }
}
