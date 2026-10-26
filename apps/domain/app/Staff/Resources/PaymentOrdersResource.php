<?php

namespace App\Staff\Resources;

use App\Models\PaymentOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Written by the payment provider webhook. The raw payload stays on the domain.
 */
final class PaymentOrdersResource extends StaffResource
{
    protected string $model = PaymentOrder::class;

    protected array $searchable = ['transaction_id', 'document_number', 'return_value'];

    protected array $sortable = ['id', 'amount_minor', 'status', 'ordered_at', 'created_at'];

    protected array $filterable = ['status', 'provider', 'payment_intent_id'];

    protected array $visible = ['id', 'payment_intent_id', 'advertiser_profile_id', 'published_ad_id', 'provider', 'transaction_id', 'document_number', 'return_value', 'amount_minor', 'currency', 'status', 'ordered_at', 'created_at'];

    protected bool $readOnly = true;

    public function query(): Builder
    {
        return parent::query()->with('advertiserProfile:id,display_name');
    }

    public function present(Model $row): array
    {
        return parent::present($row) + ['advertiser_name' => $row->advertiserProfile?->display_name];
    }
}
