<?php

use App\Domain\Files\FileStorage;
use App\Support\GrpcListenAddress;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Internal gRPC for other services. Backoffice uploads files and invalidates marketing.
// ponytail: JSON lines over TCP. Upgrade path: spiral/roadrunner-grpc.
$listen = GrpcListenAddress::platformApi();
$server = stream_socket_server($listen, $errno, $errstr);
if ($server === false) {
    fwrite(STDERR, "grpc server failed to listen on {$listen}: {$errstr} ({$errno})\n");
    exit(1);
}

fwrite(STDOUT, "grpc server listening on {$listen}\n");

while (true) {
    $connection = @stream_socket_accept($server, -1);
    if ($connection === false) {
        continue;
    }

    try {
        $line = fgets($connection);
        $request = $line === false ? null : json_decode($line, true);

        if (! is_array($request) || ($request['caller'] ?? '') !== 'BACKOFFICE') {
            fwrite($connection, json_encode(['ok' => false, 'error' => 'unknown rpc or caller'])."\n");
            fclose($connection);

            continue;
        }

        $rpc = (string) ($request['rpc'] ?? '');
        $payload = (array) ($request['payload'] ?? []);

        if ($rpc === 'UploadFile') {
            $record = $app->make(FileStorage::class)->upload(
                base64_decode((string) ($payload['contents_base64'] ?? ''), true) ?: '',
                trim((string) ($payload['folder'] ?? ''), '/'),
                (string) ($payload['visibility'] ?? 'private'),
                null,
                array_map('strval', (array) ($payload['allowed_user_ids'] ?? [])),
                array_map('strval', (array) ($payload['audiences'] ?? [])),
                (string) ($payload['original_name'] ?? 'file'),
                (string) ($payload['mime'] ?? 'application/octet-stream'),
            );
            fwrite($connection, json_encode(['ok' => true, 'result' => $record])."\n");
        } elseif ($rpc === 'InvalidateMarketing') {
            $removed = 0;
            try {
                Cache::tags(['marketing'])->flush();
                $removed = 1;
            } catch (Throwable) {
                Cache::flush();
            }

            $url = (string) (getenv('NEXT_REVALIDATE_URL') ?: 'http://platform:3000/api/revalidate');
            $token = (string) (getenv('REVALIDATE_TOKEN') ?: '');
            try {
                Http::withHeaders(['x-revalidate-token' => $token])
                    ->timeout(3)
                    ->post($url, ['tags' => ['marketing', 'seo']]);
            } catch (Throwable $e) {
                fwrite(STDERR, 'revalidate failed: '.$e->getMessage()."\n");
            }

            fwrite($connection, json_encode(['ok' => true, 'result' => ['removed' => $removed]])."\n");
        } else {
            fwrite($connection, json_encode(['ok' => false, 'error' => 'unknown rpc or caller'])."\n");
        }
    } catch (Throwable $e) {
        fwrite($connection, json_encode(['ok' => false, 'error' => $e::class.': '.$e->getMessage()])."\n");
    }

    fclose($connection);
}
