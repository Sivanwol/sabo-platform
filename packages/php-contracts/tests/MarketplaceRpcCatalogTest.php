<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Generated\RpcCatalog;

class MarketplaceRpcCatalogTest extends TestCase
{
    public function test_marketplace_rpcs_are_backoffice_only(): void
    {
        $rows = [];
        foreach (RpcCatalog::all() as $row) {
            $rows[$row['service'].'.'.$row['rpc']] = $row;
        }

        $expected = [
            'StaffMarketplaceService.GetSettings' => 6540,
            'StaffMarketplaceService.SaveSettings' => 6541,
            'StaffMarketplaceService.SimulatePricing' => 6542,
            'StaffMarketplaceService.ModerateAd' => 6543,
            'StaffMarketplaceService.ImproveAdText' => 6544,
            'StaffMarketplaceService.AuthorizeExportDownload' => 6545,
            'FileUrlService.Sign' => 5008,
        ];
        foreach ($expected as $name => $code) {
            $this->assertArrayHasKey($name, $rows, $name);
            $this->assertSame($code, $rows[$name]['code'], $name);
            $this->assertSame(['BACKOFFICE'], $rows[$name]['callers'], $name);
        }
    }
}
