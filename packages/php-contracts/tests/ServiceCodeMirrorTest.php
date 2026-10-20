<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\ServiceCode;

class ServiceCodeMirrorTest extends TestCase
{
    public function test_php_enum_covers_every_proto_case(): void
    {
        $proto = dirname(__DIR__, 2).'/contracts/proto/sabo/registry/service_codes.proto';
        preg_match_all('/^\s+([A-Z0-9_]+) = (\d+);/m', (string) file_get_contents($proto), $matches, PREG_SET_ORDER);
        $php = [];
        foreach (ServiceCode::cases() as $case) {
            $php[$case->value] = true;
        }
        foreach ($matches as $match) {
            $this->assertArrayHasKey((int) $match[2], $php, $match[1]);
        }
        $this->assertGreaterThan(10, count($matches));
    }

    public function test_error_codes_are_names_not_numbers(): void
    {
        foreach (ErrorCode::cases() as $case) {
            $this->assertMatchesRegularExpression('/^[A-Z_]+$/', $case->value);
        }
    }
}
