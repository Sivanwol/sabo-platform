<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Generated\RpcCatalog;

class MarketingRpcCatalogTest extends TestCase
{
    public function test_marketing_service_rpcs_are_in_the_catalog(): void
    {
        $rpcs = [];
        foreach (RpcCatalog::all() as $row) {
            if ($row['service'] === 'MarketingService') {
                $rpcs[$row['rpc']] = $row;
            }
        }

        $expected = [
            'GetHomePayload' => ['code' => 6401, 'callers' => ['PLATFORM_API']],
            'GetCourierPayload' => ['code' => 6402, 'callers' => ['PLATFORM_API']],
            'ListDeliveries' => ['code' => 6403, 'callers' => ['PLATFORM_API']],
            'ListFaqs' => ['code' => 6404, 'callers' => ['BACKOFFICE']],
            'UpsertFaq' => ['code' => 6405, 'callers' => ['BACKOFFICE']],
            'DeleteFaq' => ['code' => 6406, 'callers' => ['BACKOFFICE']],
            'GetHomeSettings' => ['code' => 6407, 'callers' => ['BACKOFFICE']],
            'UpsertHomeSettings' => ['code' => 6408, 'callers' => ['BACKOFFICE']],
            'ListRecommendations' => ['code' => 6409, 'callers' => ['BACKOFFICE']],
            'UpsertRecommendation' => ['code' => 6410, 'callers' => ['BACKOFFICE']],
            'DeleteRecommendation' => ['code' => 6411, 'callers' => ['BACKOFFICE']],
        ];

        foreach ($expected as $rpc => $want) {
            $this->assertArrayHasKey($rpc, $rpcs, $rpc);
            $this->assertSame($want['code'], $rpcs[$rpc]['code'], $rpc);
            $this->assertSame($want['callers'], $rpcs[$rpc]['callers'], $rpc);
        }
    }
}
