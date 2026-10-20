<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Envelope;
use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\LogSummary;
use Sabo\Contracts\Sanitizer;
use Sabo\Contracts\ServiceCode;

class LogSummaryTest extends TestCase
{
    public function test_list_is_count_and_edges(): void
    {
        $summary = LogSummary::of([
            ['type' => 'Ad', 'id' => 1201],
            ['type' => 'Ad', 'id' => 1340],
        ]);

        $this->assertSame(2, $summary['count']);
        $this->assertSame(1201, $summary['first_id']);
        $this->assertSame(1340, $summary['last_id']);
        $this->assertArrayNotHasKey(0, $summary);
    }

    public function test_envelope_status_follows_errors(): void
    {
        $ok = Envelope::make(ServiceCode::GuestSeoPageShow, ['title' => 'Sabo']);
        $this->assertTrue($ok['status']);
        $this->assertSame(1001, $ok['service']);

        $bad = Envelope::make(ServiceCode::GuestRegisterEsekStart, ['x' => 1], [[
            'code' => ErrorCode::ValidationFailed->value,
            'message' => 'bad',
        ]]);
        $this->assertFalse($bad['status']);
        $this->assertNull($bad['data']);
    }

    public function test_sanitizer_masks_and_drops(): void
    {
        $clean = Sanitizer::scrub([
            'password' => 'secret',
            'authorization' => 'Bearer x',
            'phone' => '0501234567',
            'name' => 'Ada',
        ]);

        $this->assertSame('[redacted]', $clean['password']);
        $this->assertArrayNotHasKey('authorization', $clean);
        $this->assertSame('Ada', $clean['name']);
        $this->assertStringEndsWith('567', $clean['phone']);
    }
}
