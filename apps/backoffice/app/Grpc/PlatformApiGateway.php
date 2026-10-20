<?php

namespace App\Grpc;

use Sabo\Contracts\Exceptions\ProviderFailed;

/**
 * Calls platform-api internal RPCs. Never holds admin rights on domain data.
 */
final class PlatformApiGateway
{
    /**
     * @param  (callable(string, string, array<string, mixed>): array<string, mixed>)|null  $transport
     */
    public function __construct(
        private readonly ?string $address = null,
        private readonly mixed $transport = null,
    ) {}

    /**
     * Drop marketing cache tags and ask Next to revalidate.
     *
     * @return array{removed: int}
     */
    public function invalidateMarketing(): array
    {
        return $this->call('InvalidateMarketing', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function call(string $rpc, array $payload): array
    {
        if (is_callable($this->transport)) {
            $result = ($this->transport)('CacheService', $rpc, $payload);

            return is_array($result) ? $result : [];
        }

        [$host, $port] = array_pad(explode(':', $this->address ?? (string) (getenv('PLATFORM_API_GRPC_ADDR') ?: 'platform-api:9002'), 2), 2, '9002');

        $socket = @stream_socket_client(sprintf('tcp://%s:%d', $host, (int) $port), $errno, $errstr, 5);
        if ($socket === false) {
            throw new ProviderFailed("platform-api unreachable: {$errstr} ({$errno})");
        }

        fwrite($socket, (string) json_encode([
            'service' => 'CacheService',
            'rpc' => $rpc,
            'caller' => 'BACKOFFICE',
            'payload' => $payload,
        ])."\n");

        $line = fgets($socket);
        fclose($socket);

        $decoded = $line === false ? null : json_decode($line, true);
        if (! is_array($decoded) || ($decoded['ok'] ?? false) !== true) {
            throw new ProviderFailed(is_array($decoded) ? (string) ($decoded['error'] ?? 'call failed') : 'call failed');
        }

        return is_array($decoded['result'] ?? null) ? $decoded['result'] : [];
    }
}
