<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Generated\RpcCatalog;

class FilesRpcCatalogTest extends TestCase
{
    public function test_files_proto_rpcs_are_in_the_catalog(): void
    {
        $rpcs = [];
        foreach (RpcCatalog::all() as $row) {
            if ($row['service'] === 'FileService') {
                $rpcs[$row['rpc']] = $row['code'];
            }
        }

        $expected = [
            'RegisterFile' => 6301,
            'GetFile' => 6302,
            'AuthorizeFileView' => 6303,
            'MoveFile' => 6304,
            'MoveFolder' => 6305,
            'DeleteFile' => 6306,
            'DeleteFolder' => 6307,
            'ListExpiringPublicFiles' => 6308,
            'MarkPublicUrlRenewed' => 6309,
        ];

        foreach ($expected as $rpc => $code) {
            $this->assertSame($code, $rpcs[$rpc] ?? null, $rpc);
        }
    }

    public function test_files_rpcs_allow_platform_api_and_worker(): void
    {
        foreach (RpcCatalog::all() as $row) {
            if ($row['service'] !== 'FileService') {
                continue;
            }
            $this->assertContains('PLATFORM_API', $row['callers'], $row['rpc']);
            $this->assertContains('PLATFORM_WORKER', $row['callers'], $row['rpc']);
        }
    }
}
