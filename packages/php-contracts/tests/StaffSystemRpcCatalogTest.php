<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Generated\RpcCatalog;

class StaffSystemRpcCatalogTest extends TestCase
{
    public function test_system_rpcs_are_backoffice_only_with_their_codes(): void
    {
        $rows = [];
        foreach (RpcCatalog::all() as $row) {
            if (in_array($row['service'], ['StaffModerationService', 'StaffSystemService'], true)) {
                $rows[$row['service'].'.'.$row['rpc']] = $row;
            }
        }

        $expected = [
            'StaffModerationService.Suspend' => 6520,
            'StaffModerationService.Release' => 6521,
            'StaffModerationService.Ban' => 6522,
            'StaffModerationService.SendPasswordReset' => 6523,
            'StaffModerationService.SetRole' => 6524,
            'StaffModerationService.CreateUser' => 6526,
            'StaffSystemService.ResolveVehicleDuplicate' => 6525,
            'StaffSystemService.GetSettings' => 6620,
            'StaffSystemService.UpsertSettings' => 6621,
        ];

        $this->assertCount(count($expected), $rows);
        foreach ($expected as $name => $code) {
            $this->assertSame($code, $rows[$name]['code'], $name);
            $this->assertSame(['BACKOFFICE'], $rows[$name]['callers'], $name);
        }
    }
}
