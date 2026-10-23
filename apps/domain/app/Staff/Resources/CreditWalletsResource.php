<?php

namespace App\Staff\Resources;

use App\Models\CreditWallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Balances change only through StaffPaymentsService.AdjustCredits, never by Save.
 */
final class CreditWalletsResource extends StaffResource
{
    protected string $model = CreditWallet::class;

    protected array $sortable = ['id', 'balance_credits', 'updated_at'];

    protected array $filterable = ['advertiser_profile_id'];

    protected array $visible = ['id', 'advertiser_profile_id', 'balance_credits', 'updated_at'];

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
        ];
    }
}
