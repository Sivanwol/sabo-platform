<?php

namespace App\Staff\Resources;

use App\Models\FulfillmentExport;

/**
 * The stored file id (path) stays server-side; downloads go through StaffMarketplaceService.
 */
final class FulfillmentExportsResource extends ReadOnlyStaffResource
{
    protected string $model = FulfillmentExport::class;

    protected array $searchable = ['filename'];

    protected array $sortable = ['filename', 'status', 'generated_at', 'sent_at', 'created_at'];

    protected array $filterable = ['status', 'published_ad_id', 'advertiser_profile_id'];

    protected array $visible = ['id', 'published_ad_id', 'advertiser_profile_id', 'filename', 'status', 'generated_at', 'sent_at', 'created_at'];
}
