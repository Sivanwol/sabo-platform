<?php

namespace App\Support;

/** Resolve the TCP listen address for the platform-api internal worker. */
class GrpcListenAddress
{
    public static function platformApi(): string
    {
        $listen = getenv('PLATFORM_API_GRPC_LISTEN');

        return is_string($listen) && $listen !== ''
            ? $listen
            : 'tcp://0.0.0.0:9002';
    }
}
