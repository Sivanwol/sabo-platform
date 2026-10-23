<?php

namespace App\Staff\Resources;

use App\Models\CreditCouponRecipient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class CreditCouponRecipientsResource extends StaffResource
{
    protected string $model = CreditCouponRecipient::class;

    protected array $searchable = ['email', 'phone'];

    protected array $sortable = ['id', 'email', 'credits', 'redeemed_at'];

    protected array $filterable = ['credit_coupon_id'];

    protected array $visible = ['id', 'credit_coupon_id', 'email', 'phone', 'credits', 'redeemed_at'];

    protected array $writable = ['credit_coupon_id', 'email', 'phone', 'credits'];

    public function query(): Builder
    {
        return parent::query()->with('coupon:id,code');
    }

    public function present(Model $row): array
    {
        return parent::present($row) + ['coupon_code' => $row->coupon?->code];
    }

    public function rules(?Model $row): array
    {
        return [
            'credit_coupon_id' => ['required', 'integer', 'exists:credit_coupons,id'],
            'email' => ['nullable', 'email', 'max:255', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:50', 'required_without:email'],
            'credits' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }

    public function prepare(array $data, ?Model $row): array
    {
        return array_map(fn (mixed $value): mixed => $value === '' ? null : $value, $data);
    }
}
