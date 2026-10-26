<?php

namespace App\Staff\Resources;

use App\Models\CreditCoupon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class CreditCouponsResource extends StaffResource
{
    protected string $model = CreditCoupon::class;

    protected array $searchable = ['code', 'name'];

    protected array $sortable = ['id', 'code', 'name', 'credits', 'expires_at', 'redemptions_count', 'recipients_count'];

    protected array $filterable = ['is_active'];

    protected array $visible = ['id', 'code', 'name', 'credits', 'max_redemptions', 'max_redemptions_per_advertiser', 'starts_at', 'expires_at', 'is_active', 'redemptions_count', 'recipients_count'];

    protected array $writable = ['code', 'name', 'credits', 'max_redemptions', 'max_redemptions_per_advertiser', 'starts_at', 'expires_at', 'is_active'];

    public function query(): Builder
    {
        return parent::query()->withCount(['redemptions', 'recipients']);
    }

    public function prepare(array $data, ?Model $row): array
    {
        if (filled($data['code'] ?? null)) {
            $data['code'] = CreditCoupon::normalizeCode((string) $data['code']);
        } elseif ($row === null) {
            $data['code'] = CreditCoupon::randomCode();
        } else {
            unset($data['code']);
        }

        return $data;
    }

    public function rules(?Model $row): array
    {
        return [
            'code' => ['required', 'string', 'max:64', Rule::unique('credit_coupons', 'code')->ignore($row?->getKey())],
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'min:1'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'max_redemptions_per_advertiser' => ['required', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ];
    }
}
