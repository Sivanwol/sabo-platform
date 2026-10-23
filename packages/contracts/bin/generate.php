<?php

/**
 * Writes PHP and TypeScript enums from the proto registry. buf lint owns the proto style.
 */
$root = dirname(__DIR__);
$repo = dirname($root, 2);
$files = glob($root.'/proto/sabo/registry/*.proto') ?: [];
$enums = [];
foreach ($files as $file) {
    $text = file_get_contents($file);
    if (! preg_match('/enum\s+(\w+)\s*\{(.*)\n\}/s', $text, $match)) {
        continue;
    }
    $cases = [];
    if (preg_match_all('/^\s*([A-Z0-9_]+)\s*=\s*(\d+)\s*(?:\[.*?\])?;/m', $match[2], $found, PREG_SET_ORDER)) {
        foreach ($found as $row) {
            $cases[] = ['name' => $row[1], 'value' => (int) $row[2]];
        }
    }
    $enums[$match[1]] = $cases;
}

$phpDir = $repo.'/packages/php-contracts/src/Generated';
$tsDir = $repo.'/packages/ts-contracts/src';
if (! is_dir($phpDir)) {
    mkdir($phpDir, 0777, true);
}
if (! is_dir($tsDir)) {
    mkdir($tsDir, 0777, true);
}

$retryable = ['RESOURCE_BUSY', 'TRANSACTION_FAILED', 'PROVIDER_FAILED'];
foreach ($enums as $name => $cases) {
    $body = "<?php\n\nnamespace Sabo\\Contracts\\Generated;\n\n/**\n * Generated from packages/contracts/proto. Do not edit.\n */\nenum {$name}: ".($name === 'ErrorCode' ? 'string' : 'int')."\n{\n";
    foreach ($cases as $case) {
        if ($case['name'] === 'SERVICE_CODE_UNSPECIFIED' || (str_ends_with($case['name'], '_UNSPECIFIED') && $case['value'] === 0 && $name !== 'ErrorCode')) {
            $const = 'Unspecified';
        } elseif ($name === 'ErrorCode' && $case['name'] === 'ERROR_CODE_UNSPECIFIED') {
            $const = 'Unspecified';
        } else {
            $const = str_replace(' ', '', ucwords(strtolower(str_replace('_', ' ', preg_replace('/^(SERVICE_CODE_|ERROR_CODE_|PAGE_KEY_|REALTIME_EVENT_)/', '', $case['name'])))));
        }
        $value = $name === 'ErrorCode'
            ? ($case['name'] === 'ERROR_CODE_UNSPECIFIED' ? "''" : "'{$case['name']}'")
            : (string) $case['value'];
        if ($name === 'ErrorCode' && $case['value'] === 0) {
            continue;
        }
        $body .= "    case {$const} = {$value};\n";
    }
    if ($name === 'ErrorCode') {
        $list = implode(', ', array_map(fn ($c) => 'self::'.str_replace(' ', '', ucwords(strtolower(str_replace('_', ' ', $c)))), $retryable));
        $body .= "\n    /**\n     * Whether the shared client may retry this code.\n     */\n    public function retryable(): bool\n    {\n        return in_array(\$this, [{$list}], true);\n    }\n";
    }
    $body .= "}\n";
    file_put_contents($phpDir.'/'.$name.'.php', $body);
    if ($name === 'ServiceCode' || $name === 'ErrorCode') {
        $rootBody = str_replace('namespace Sabo\\Contracts\\Generated;', 'namespace Sabo\\Contracts;', $body);
        file_put_contents($repo.'/packages/php-contracts/src/'.$name.'.php', $rootBody);
    }
}

$ts = "/** Generated from packages/contracts/proto. Do not edit. */\n";
foreach ($enums as $name => $cases) {
    $ts .= "export const {$name} = {\n";
    foreach ($cases as $case) {
        if ($name === 'ErrorCode') {
            if ($case['value'] === 0) {
                continue;
            }
            $ts .= "    {$case['name']}: \"{$case['name']}\",\n";
        } else {
            $ts .= "    {$case['name']}: {$case['value']},\n";
        }
    }
    $ts .= "} as const;\n\nexport type {$name} = (typeof {$name})[keyof typeof {$name}];\n\n";
}
// Slugs that a CMS page must not take. One list for the domain and the Next.js app.
$reserved = json_decode((string) file_get_contents($root.'/reserved-slugs.json'), true, 512, JSON_THROW_ON_ERROR);
$ts .= 'export const RESERVED_SLUGS = '.json_encode($reserved, JSON_UNESCAPED_SLASHES)." as const;\n\nexport type ReservedSlug = (typeof RESERVED_SLUGS)[number];\n";
file_put_contents($tsDir.'/index.ts', $ts);
file_put_contents(
    $phpDir.'/ReservedSlugs.php',
    "<?php\n\nnamespace Sabo\\Contracts\\Generated;\n\n/**\n * Generated from packages/contracts/reserved-slugs.json. Do not edit.\n */\nfinal class ReservedSlugs\n{\n    /**\n     * @return list<string>\n     */\n    public static function all(): array\n    {\n        return ".var_export($reserved, true).";\n    }\n}\n",
);

/**
 * @return list<array{name: string, body: string}>
 */
function protoBlocks(string $text, string $keyword): array
{
    $blocks = [];
    $offset = 0;
    while (($pos = strpos($text, $keyword.' ', $offset)) !== false) {
        if (! preg_match('/\G'.preg_quote($keyword, '/').'\s+(\w+)\s*\{/s', $text, $match, 0, $pos)) {
            break;
        }
        $open = strpos($text, '{', $pos);
        if ($open === false) {
            break;
        }
        $depth = 0;
        $length = strlen($text);
        for ($i = $open; $i < $length; $i++) {
            $char = $text[$i];
            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;
                if ($depth === 0) {
                    $blocks[] = [
                        'name' => $match[1],
                        'body' => substr($text, $open + 1, $i - $open - 1),
                    ];
                    $offset = $i + 1;
                    break;
                }
            }
        }
    }

    return $blocks;
}

/**
 * @return list<array{name: string, body: string}>
 */
function protoRpcBlocks(string $text): array
{
    $blocks = [];
    $offset = 0;
    while (preg_match('/\s*rpc\s+(\w+)\([^)]*\)\s+returns\s+\([^)]*\)\s*\{/s', $text, $match, PREG_OFFSET_CAPTURE, $offset)) {
        $name = $match[1][0];
        $open = (int) $match[0][1] + strlen($match[0][0]) - 1;
        $depth = 0;
        $length = strlen($text);
        for ($i = $open; $i < $length; $i++) {
            $char = $text[$i];
            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;
                if ($depth === 0) {
                    $blocks[] = [
                        'name' => $name,
                        'body' => substr($text, $open + 1, $i - $open - 1),
                    ];
                    $offset = $i + 1;
                    break;
                }
            }
        }
    }

    return $blocks;
}

$rpcFile = $repo.'/packages/php-contracts/src/Generated/RpcCatalog.php';
$rpcs = [];
$rpcProtoFiles = [];
foreach (['domain', 'platform'] as $area) {
    foreach (glob($root.'/proto/sabo/'.$area.'/v1/*.proto') ?: [] as $file) {
        $rpcProtoFiles[] = $file;
    }
}
foreach ($rpcProtoFiles as $file) {
    $text = file_get_contents($file);
    foreach (protoBlocks($text, 'service') as $service) {
        foreach (protoRpcBlocks($service['body']) as $rpc) {
            preg_match('/service_code\)\s*=\s*(\d+)/', $rpc['body'], $code);
            preg_match('/deadline_ms\)\s*=\s*(\d+)/', $rpc['body'], $deadline);
            preg_match_all('/(PLATFORM_API|PLATFORM_WORKER|BACKOFFICE)/', $rpc['body'], $callers);
            $rpcs[] = [
                'service' => $service['name'],
                'rpc' => $rpc['name'],
                'code' => (int) ($code[1] ?? 0),
                'deadline' => (int) ($deadline[1] ?? 3000),
                'callers' => array_values(array_unique($callers[1] ?? [])),
            ];
        }
    }
}
$export = var_export($rpcs, true);
file_put_contents($rpcFile, "<?php\n\nnamespace Sabo\\Contracts\\Generated;\n\n/**\n * Generated RPC access list. Do not edit.\n */\nfinal class RpcCatalog\n{\n    /**\n     * @return list<array{service: string, rpc: string, code: int, deadline: int, callers: list<string>}>\n     */\n    public static function all(): array\n    {\n        return {$export};\n    }\n}\n");

echo 'generated '.count($enums).' enums and '.count($rpcs)." rpcs\n";
