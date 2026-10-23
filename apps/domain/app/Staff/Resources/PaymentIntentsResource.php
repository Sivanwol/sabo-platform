<?php

namespace App\Staff\Resources;

use App\Models\PaymentIntent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The payment URL is a bearer link, so rows only say whether one exists.
 * Staff fetch it through StaffPaymentsService.OpenPaymentLink, which is audited.
 */
final class PaymentIntentsResource extends StaffResource
{
    protected string $model = PaymentIntent::class;

    protected array $searchable = ['local_reference', 'cardcom_low_profile_code'];

    protected array $sortable = ['id', 'amount_minor', 'status', 'paid_at', 'created_at'];

    protected array $filterable = ['status', 'provider'];

    protected array $visible = ['id', 'advertiser_profile_id', 'published_ad_id', 'provider', 'local_reference', 'cardcom_low_profile_code', 'amount_minor', 'currency', 'vat_rate', 'status', 'paid_at', 'created_at'];

    protected bool $readOnly = true;

    public function query(): Builder
    {
        return parent::query()->with('advertiserProfile:id,display_name');
    }

    public function present(Model $row): array
    {
        return parent::present($row) + [
            'advertiser_name' => $row->advertiserProfile?->display_name,
            'has_payment_link' => filled($row->payment_url),
        ];
    }
}
