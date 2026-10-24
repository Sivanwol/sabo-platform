<?php

use App\Domain\Cache\TagInvalidator;
use App\Domain\Files\FileStorage;
use App\Mail\TemplatedMailSender;
use App\Support\GrpcListenAddress;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Internal gRPC for other services. Backoffice uploads files, invalidates cache, sends mail.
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

        $caller = (string) ($request['caller'] ?? '');
        if (! is_array($request) || ! in_array($caller, ['BACKOFFICE', 'PLATFORM_API'], true)) {
            fwrite($connection, json_encode(['ok' => false, 'error' => 'unknown rpc or caller'])."\n");
            fclose($connection);

            continue;
        }

        $rpc = (string) ($request['rpc'] ?? '');
        $payload = (array) ($request['payload'] ?? []);
        $mail = $app->make(TemplatedMailSender::class);

        if ($rpc === 'UploadFile' && $caller === 'BACKOFFICE') {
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
        } elseif ($rpc === 'InvalidateMarketing' && $caller === 'BACKOFFICE') {
            fwrite($connection, json_encode(['ok' => true, 'result' => $app->make(TagInvalidator::class)->invalidateMarketing()])."\n");
        } elseif ($rpc === 'SignFileUrl' && $caller === 'BACKOFFICE') {
            fwrite($connection, json_encode(['ok' => true, 'result' => ['url' => $app->make(FileStorage::class)->url((string) ($payload['file_id'] ?? ''))]])."\n");
        } elseif ($rpc === 'InvalidateTags' && $caller === 'BACKOFFICE') {
            fwrite($connection, json_encode(['ok' => true, 'result' => $app->make(TagInvalidator::class)->invalidate((array) ($payload['tags'] ?? []))])."\n");
        } elseif ($rpc === 'Preview' && $caller === 'BACKOFFICE') {
            $kind = (string) ($payload['kind'] ?? 'admin');
            $template = (string) ($payload['template'] ?? '');
            fwrite($connection, json_encode(['ok' => true, 'result' => $mail->preview($kind, $template)])."\n");
        } elseif ($rpc === 'TestSend' && $caller === 'BACKOFFICE') {
            $kind = (string) ($payload['kind'] ?? 'admin');
            $template = (string) ($payload['template'] ?? 'staff-login');
            $catalog = $app->make(\App\Mail\MailTemplateCatalog::class);
            $result = $mail->send($kind, $template, (string) ($payload['to'] ?? ''), $catalog->sampleData($kind, $template));
            fwrite($connection, json_encode(['ok' => true, 'result' => $result])."\n");
        } elseif ($rpc === 'Send') {
            $data = [];
            foreach ((array) ($payload['data'] ?? []) as $key => $value) {
                $data[(string) $key] = (string) $value;
            }
            $result = $mail->send(
                (string) ($payload['kind'] ?? ''),
                (string) ($payload['template'] ?? ''),
                (string) ($payload['to'] ?? ''),
                $data,
            );
            fwrite($connection, json_encode(['ok' => true, 'result' => $result])."\n");
        } else {
            fwrite($connection, json_encode(['ok' => false, 'error' => 'unknown rpc or caller'])."\n");
        }
    } catch (Throwable $e) {
        fwrite($connection, json_encode(['ok' => false, 'error' => $e::class.': '.$e->getMessage()])."\n");
    }

    fclose($connection);
}
