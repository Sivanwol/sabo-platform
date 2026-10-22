<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Generated\RpcCatalog;

class IdentityRpcCatalogTest extends TestCase
{
    public function test_authenticate_staff_is_backoffice_only(): void
    {
        $row = null;
        foreach (RpcCatalog::all() as $entry) {
            if ($entry['service'] === 'IdentityService' && $entry['rpc'] === 'AuthenticateStaff') {
                $row = $entry;
                break;
            }
        }

        $this->assertNotNull($row);
        $this->assertSame(6004, $row['code']);
        $this->assertSame(['BACKOFFICE'], $row['callers']);
    }
}
