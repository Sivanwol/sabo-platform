<?php

namespace App\Support;

/** Resolve the TCP listen address for the domain JSON-over-TCP worker. */
class GrpcListenAddress
{
    public static function domain(): string
    {
        $listen = getenv('DOMAIN_GRPC_LISTEN');

        return is_string($listen) && $listen !== ''
            ? $listen
            : 'tcp://0.0.0.0:9001';
    }
}
