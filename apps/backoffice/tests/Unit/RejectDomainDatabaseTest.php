<?php

namespace Tests\Unit;

use App\Support\RejectDomainDatabase;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class RejectDomainDatabaseTest extends TestCase
{
    public function test_empty_urls_are_allowed(): void
    {
        RejectDomainDatabase::check(null, null);
        RejectDomainDatabase::check('', '');
        $this->assertTrue(true);
    }

    public function test_database_url_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        RejectDomainDatabase::check('postgres://domain', null);
    }

    public function test_db_url_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        RejectDomainDatabase::check(null, 'postgres://domain');
    }
}
