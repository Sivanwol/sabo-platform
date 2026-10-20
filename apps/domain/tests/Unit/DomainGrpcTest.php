<?php

namespace Tests\Unit;

use App\Grpc\CallerGuard;
use App\Grpc\GrpcWorker;
use App\Grpc\LockedWrite;
use App\Grpc\SeoHandler;
use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Exceptions\ConflictStale;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Exceptions\ResourceBusy;

class DomainGrpcTest extends TestCase
{
    public function test_worker_cannot_call_staff_only_seo_write(): void
    {
        $this->expectException(PermissionDenied::class);
        (new CallerGuard)->allow('SeoService', 'UpsertPage', 'PLATFORM_WORKER');
    }

    public function test_lock_failure_survives_three_attempts(): void
    {
        $tries = 0;
        try {
            (new LockedWrite)->run(function () use (&$tries) {
                $tries++;
                throw new ResourceBusy(attemptsMade: $tries);
            });
            $this->fail('expected busy');
        } catch (ResourceBusy $e) {
            $this->assertSame(3, $tries);
            $this->assertTrue($e->retryable);
        }
    }

    public function test_stale_seo_version_conflicts(): void
    {
        $handler = new SeoHandler([
            'home' => ['key' => 'home', 'title' => 'Sabo', 'version' => 2],
        ]);
        $saved = $handler->upsert(['key' => 'home', 'title' => 'Sabo', 'version' => 2]);
        $this->assertSame(3, $saved['version']);

        $this->expectException(ConflictStale::class);
        $handler->upsert(['key' => 'home', 'title' => 'Other', 'version' => 1]);
    }

    public function test_worker_rejects_a_caller_outside_the_proto_list(): void
    {
        $this->expectException(PermissionDenied::class);
        (new GrpcWorker)->handle('SeoService', 'UpsertPage', 'PLATFORM_WORKER', [
            'key' => 'home',
            'title' => 'Sabo',
        ]);
    }
}
