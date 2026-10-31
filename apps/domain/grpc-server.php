<?php

use App\Grpc\GrpcWorker;
use App\Support\GrpcListenAddress;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$worker = $app->make(GrpcWorker::class);

// ponytail: one worker per connection keeps handlers free of shared state.
// Ceiling: one request per TCP connection, no keep-alive. Upgrade path:
// RoadRunner (spiral/roadrunner-grpc) once ext-grpc lands in the image.
$listen = GrpcListenAddress::domain();
$server = stream_socket_server($listen, $errno, $errstr);
if ($server === false) {
    fwrite(STDERR, "grpc server failed to listen on {$listen}: {$errstr} ({$errno})\n");
    exit(1);
}

fwrite(STDOUT, "grpc server listening on {$listen}\n");

// exec makes PHP PID 1 in the container; PID 1 ignores SIGTERM without a handler,
// so Railway could never stop the old deployment and the new one hung before post-deploy.
$running = true;
pcntl_async_signals(true);
foreach ([SIGTERM, SIGINT] as $signal) {
    pcntl_signal($signal, static function () use (&$running) {
        fwrite(STDOUT, "grpc server received stop signal, exiting\n");
        $running = false;
    });
}

while ($running) {
    $connection = @stream_socket_accept($server, 1);
    if ($connection === false) {
        continue;
    }

    try {
        $line = fgets($connection);
        $request = $line === false ? null : json_decode($line, true);

        if (! is_array($request)) {
            fwrite($connection, json_encode(['ok' => false, 'error' => 'invalid grpc request'])."\n");
        } else {
            $result = $worker->handle(
                (string) ($request['service'] ?? ''),
                (string) ($request['rpc'] ?? ''),
                (string) ($request['caller'] ?? ''),
                (array) ($request['payload'] ?? []),
                isset($request['actor']) && is_array($request['actor']) ? $request['actor'] : null,
            );
            fwrite($connection, json_encode(['ok' => true, 'result' => $result ?? new stdClass])."\n");
        }
    } catch (Throwable $e) {
        fwrite($connection, json_encode(['ok' => false, 'error' => $e::class.': '.$e->getMessage()])."\n");
    }

    fclose($connection);
}
