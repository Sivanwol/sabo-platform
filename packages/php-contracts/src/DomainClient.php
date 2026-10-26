<?php

namespace Sabo\Contracts;

use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Staff\StaffActor;

/**
 * Sends one domain RPC over the internal network.
 *
 * ponytail: JSON lines over TCP instead of a protobuf gRPC stack. Ceiling: the
 * wire format is not the generated proto types, so the contracts stay the
 * source of truth by convention only. Upgrade path: spiral/roadrunner-grpc
 * plus ext-grpc in the domain image and generated stubs here.
 */
class DomainClient
{
    public function __construct(private readonly string $address) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array{user_id: string, roles: list<string>}|StaffActor|null  $actor
     * @return array<string, mixed>
     */
    public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
    {
        [$host, $port] = $this->splitAddress();
        $timeout = (float) (getenv('DOMAIN_GRPC_TIMEOUT') ?: 5);

        $socket = @stream_socket_client(
            sprintf('tcp://%s:%d', $host, $port),
            $errno,
            $errstr,
            $timeout,
        );
        if ($socket === false) {
            throw new Exceptions\ProviderFailed("domain unreachable: {$errstr} ({$errno})");
        }
        stream_set_timeout($socket, (int) $timeout);

        $request = [
            'service' => $service,
            'rpc' => $rpc,
            'caller' => $caller,
            'payload' => $payload,
        ];
        $normalized = $actor instanceof StaffActor ? $actor->toArray() : $actor;
        if (is_array($normalized)) {
            $request['actor'] = $normalized;
        }

        fwrite($socket, (string) json_encode($request)."\n");

        $line = fgets($socket);
        fclose($socket);

        if ($line === false) {
            throw new ProviderFailed('domain closed the connection without a reply');
        }

        $decoded = json_decode($line, true);
        if (! is_array($decoded)) {
            throw new ProviderFailed('domain returned an unreadable reply');
        }

        if (($decoded['ok'] ?? false) !== true) {
            throw WireError::toException((string) ($decoded['error'] ?? 'domain rpc failed'));
        }

        $result = $decoded['result'] ?? [];

        return is_array($result) ? $result : [];
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function splitAddress(): array
    {
        [$host, $port] = array_pad(explode(':', $this->address, 2), 2, '9001');

        return [$host, (int) $port];
    }
}
