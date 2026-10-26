<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Generated\ReservedSlugs;
use Sabo\Contracts\Generated\RpcCatalog;

class ContentRpcCatalogTest extends TestCase
{
    public function test_content_rpcs_have_codes_and_callers(): void
    {
        $rows = [];
        foreach (RpcCatalog::all() as $row) {
            if (in_array($row['service'], ['StaffContentService', 'GuestContentService'], true)) {
                $rows[$row['service'].'.'.$row['rpc']] = $row;
            }
        }

        $expected = [
            'StaffContentService.List' => [6701, 'BACKOFFICE'],
            'StaffContentService.Get' => [6702, 'BACKOFFICE'],
            'StaffContentService.Create' => [6703, 'BACKOFFICE'],
            'StaffContentService.SaveDraft' => [6704, 'BACKOFFICE'],
            'StaffContentService.Publish' => [6705, 'BACKOFFICE'],
            'StaffContentService.Unpublish' => [6706, 'BACKOFFICE'],
            'StaffContentService.Delete' => [6707, 'BACKOFFICE'],
            'StaffContentService.ListRevisions' => [6708, 'BACKOFFICE'],
            'StaffContentService.RestoreRevision' => [6709, 'BACKOFFICE'],
            'StaffContentService.RepublishRevision' => [6710, 'BACKOFFICE'],
            'StaffContentService.MintPreviewToken' => [6711, 'BACKOFFICE'],
            'GuestContentService.GetPublishedBySlug' => [6712, 'PLATFORM_API'],
            'GuestContentService.GetPreview' => [6713, 'PLATFORM_API'],
            'GuestContentService.ListFooterLinks' => [6714, 'PLATFORM_API'],
            'GuestContentService.GetMarkdown' => [6715, 'PLATFORM_API'],
            'GuestContentService.SaveDraftFromPreview' => [6716, 'PLATFORM_API'],
            'GuestContentService.ListRevisionsFromPreview' => [6717, 'PLATFORM_API'],
            'GuestContentService.RestoreRevisionFromPreview' => [6718, 'PLATFORM_API'],
        ];

        $this->assertCount(count($expected), $rows);
        foreach ($expected as $name => [$code, $caller]) {
            $this->assertArrayHasKey($name, $rows, $name);
            $this->assertSame($code, $rows[$name]['code'], $name);
            $this->assertSame([$caller], $rows[$name]['callers'], $name);
        }
    }

    public function test_reserved_slugs_cover_static_guest_routes(): void
    {
        foreach (['terms', 'privacy', 'cookies', 'accessibility', 'api', 'preview'] as $slug) {
            $this->assertContains($slug, ReservedSlugs::all());
        }
    }
}
