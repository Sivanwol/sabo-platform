<?php

namespace App\Staff\Resources;

use App\Models\CreditLedgerEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class CreditLedgerEntriesResource extends StaffResource
{
    protected string $model = CreditLedgerEntry::class;

    protected array $searchable = ['description'];

    protected array $sortable = ['id', 'created_at', 'type', 'credits_delta', 'balance_after'];

    protected array $filterable = ['type', 'credit_wallet_id', 'advertiser_profile_id'];

    protected array $visible = ['id', 'credit_wallet_id', 'advertiser_profile_id', 'published_ad_id', 'type', 'credits_delta', 'balance_after', 'description', 'expires_at', 'created_at'];

    protected bool $readOnly = true;

    public function query(): Builder
    {
        return parent::query()->with('advertiserProfile.user:id,email');
    }

    public function present(Model $row): array
    {
        return parent::present($row) + [
            'advertiser_name' => $row->advertiserProfile?->display_name,
            'advertiser_email' => $row->advertiserProfile?->user?->email,
            'coupon_code' => data_get($row->metadata, 'coupon_code'),
        ];
    }
}
