<?php

namespace App\Staff\Resources;

use App\Models\PublishedAd;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Ads are read here. Suspend, remove, promote and text edits are StaffMarketplaceService RPCs.
 */
final class PublishedAdsResource extends ReadOnlyStaffResource
{
    protected string $model = PublishedAd::class;

    protected array $searchable = ['title', 'public_number'];

    protected array $sortable = ['public_number', 'title', 'status', 'weight', 'starts_at', 'ends_at', 'created_at'];

    protected array $filterable = ['status', 'payment_status', 'is_internal', 'city_id', 'advertiser_profile_id'];

    protected array $visible = [
        'id', 'public_number', 'title', 'body', 'status', 'payment_status', 'weight', 'is_internal', 'charged_credits',
        'city_id', 'advertiser_profile_id', 'starts_at', 'ends_at', 'suspended_at', 'created_at',
    ];

    public function query(): Builder
    {
        return parent::query()->with(['city:id,name', 'advertiserProfile:id,display_name']);
    }

    public function present(Model $row): array
    {
        return parent::present($row) + [
            'city_name' => $row->city?->name,
            'advertiser_name' => $row->advertiserProfile?->display_name,
        ];
    }
}
