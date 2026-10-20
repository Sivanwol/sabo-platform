<?php

declare(strict_types=1);

/**
 * Idempotent MinIO bucket bootstrap for local Docker.
 * ponytail: minimal dotenv parse — no Laravel boot; upgrade path: artisan command.
 */

function loadDotEnv(string $path): void
{
    if (! is_readable($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\"'");

        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
    }
}

loadDotEnv('/app/.env');

$endpoint = (string) (getenv('AWS_ENDPOINT') ?: 'http://minio:9000');
$key = (string) (getenv('AWS_ACCESS_KEY_ID') ?: 'sabo');
$secret = (string) (getenv('AWS_SECRET_ACCESS_KEY') ?: 'sabosabo');
$region = (string) (getenv('AWS_DEFAULT_REGION') ?: 'us-east-1');
$bucket = (string) (getenv('AWS_BUCKET') ?: 'sabo');

$autoload = '/app/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;

    $client = new Aws\S3\S3Client([
        'version' => 'latest',
        'region' => $region,
        'endpoint' => $endpoint,
        'use_path_style_endpoint' => filter_var(getenv('AWS_USE_PATH_STYLE_ENDPOINT') ?: 'true', FILTER_VALIDATE_BOOLEAN),
        'credentials' => [
            'key' => $key,
            'secret' => $secret,
        ],
    ]);

    if (! $client->doesBucketExist($bucket)) {
        $client->createBucket(['Bucket' => $bucket]);
        fwrite(STDOUT, "Created bucket {$bucket}\n");
    } else {
        fwrite(STDOUT, "Bucket {$bucket} already exists\n");
    }

    exit(0);
}

$base = rtrim($endpoint, '/');
$listUrl = "{$base}/{$bucket}/";
$context = stream_context_create([
    'http' => [
        'method' => 'HEAD',
        'header' => "Authorization: AWS {$key}:{$secret}\r\n",
        'ignore_errors' => true,
    ],
]);

$headers = @get_headers($listUrl, true, $context);
$status = is_array($headers) && isset($headers[0]) ? (string) $headers[0] : '';

if (str_contains($status, '200') || str_contains($status, '403')) {
    fwrite(STDOUT, "Bucket {$bucket} already exists (HTTP fallback)\n");
    exit(0);
}

$putContext = stream_context_create([
    'http' => [
        'method' => 'PUT',
        'header' => "Authorization: AWS {$key}:{$secret}\r\nContent-Length: 0\r\n",
        'ignore_errors' => true,
    ],
]);

$putHeaders = @get_headers($listUrl, true, $putContext);
$putStatus = is_array($putHeaders) && isset($putHeaders[0]) ? (string) $putHeaders[0] : '';

if (! str_contains($putStatus, '200') && ! str_contains($putStatus, '409')) {
    fwrite(STDERR, "Failed to create bucket {$bucket}: {$putStatus}\n");
    exit(1);
}

fwrite(STDOUT, "Created bucket {$bucket} (HTTP fallback)\n");
