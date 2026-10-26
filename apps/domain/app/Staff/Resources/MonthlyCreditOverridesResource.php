<?php

namespace App\Staff\Resources;

use App\Models\MonthlyCreditOverride;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class MonthlyCreditOverridesResource extends StaffResource
{
    protected string $model = MonthlyCreditOverride::class;

    protected array $searchable = ['reason', 'user.email', 'user.phone'];

    protected array $sortable = ['id', 'credits', 'starts_at', 'ends_at', 'created_at'];

    protected array $filterable = ['is_excluded'];

    protected array $visible = ['id', 'user_id', 'is_excluded', 'credits', 'reason', 'starts_at', 'ends_at', 'created_at'];

    protected array $writable = ['user_id', 'is_excluded', 'credits', 'reason', 'starts_at', 'ends_at'];

    public function query(): Builder
    {
        return MonthlyCreditOverride::query()->with('user:id,email,phone');
    }

    public function present(Model $row): array
    {
        $out = parent::present($row);
        if ($row instanceof MonthlyCreditOverride) {
            $out['user_email'] = $row->user?->email;
            $out['user_phone'] = $row->user?->phone;
        }

        return $out;
    }
}
