<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Architecture\SourceScanner;
use Sabo\Contracts\CacheService;
use Sabo\Contracts\ContractValidator;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ResourceBusy;
use Sabo\Contracts\GrpcClient;
use Sabo\Contracts\RedisLock;
use Sabo\Contracts\SchemaRegistry;

class RuntimeTest extends TestCase
{
    public function test_retry_stops_after_two_and_skips_non_retryable(): void
    {
        $client = new GrpcClient();
        $tries = 0;
        try {
            $client->call('SeoService', 'GetPage', 'PLATFORM_API', function () use (&$tries) {
                $tries++;
                throw new ResourceBusy();
            });
            $this->fail('expected throw');
        } catch (ResourceBusy) {
            $this->assertSame(3, $tries);
        }

        $once = 0;
        try {
            $client->call('SeoService', 'GetPage', 'PLATFORM_API', function () use (&$once) {
                $once++;
                throw new NotFound();
            });
        } catch (NotFound) {
            $this->assertSame(1, $once);
        }
    }

    public function test_unknown_caller_is_denied(): void
    {
        $client = new GrpcClient();
        $this->expectException(\Sabo\Contracts\Exceptions\PermissionDenied::class);
        $client->call('SeoService', 'UpsertPage', 'PLATFORM_API', fn () => null);
    }

    public function test_cache_scopes_and_outage(): void
    {
        $cache = new CacheService();
        $calls = 0;
        $source = function () use (&$calls) {
            $calls++;

            return 'page';
        };
        $this->assertSame('BYPASS', $cache->remember('NONE', 'seo', 60, $source)['header']);
        $this->assertSame('MISS', $cache->remember('PUBLIC', 'seo', 60, $source)['header']);
        $this->assertSame('HIT', $cache->remember('PUBLIC', 'seo', 60, $source)['header']);
        $this->assertSame(2, $calls);

        $down = new CacheService(down: true);
        $this->assertSame('BYPASS', $down->remember('PUBLIC', 'seo', 60, fn () => 'x')['header']);
    }

    public function test_lock_failure_raises_resource_busy(): void
    {
        $lock = new RedisLock();
        $this->expectException(ResourceBusy::class);
        $lock->run(fn () => false, fn () => 'ran');
    }

    public function test_schema_rejects_an_empty_seo_page(): void
    {
        $errors = (new ContractValidator())->errors(['key' => ''], (new SchemaRegistry())->get('seo-page'));
        $this->assertNotSame([], $errors);
        $this->assertSame('VALIDATION_FAILED', $errors[0]['code']);
    }

    public function test_scanner_requires_begin_and_a_description(): void
    {
        $bad = "class A { public function run(): void { if (true) {} } }";
        $this->assertFalse(SourceScanner::beginsBeforeBranch($bad));
        $this->assertContains('run', SourceScanner::missingDocblocks($bad));

        $good = "class A { /** Runs the flow. */ public function run(ProcessLog \$log): void { \$log->begin('a'); if (true) {} } }";
        $this->assertTrue(SourceScanner::beginsBeforeBranch($good));
        $this->assertSame([], SourceScanner::missingDocblocks($good));
    }
}
