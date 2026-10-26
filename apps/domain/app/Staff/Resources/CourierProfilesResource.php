<?php

namespace App\Staff\Resources;

use App\Models\CourierProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class CourierProfilesResource extends ReadOnlyStaffResource
{
    protected string $model = CourierProfile::class;

    protected array $searchable = ['vehicle_identifier'];

    protected array $sortable = ['vehicle_type', 'created_at'];

    protected array $filterable = ['vehicle_type', 'city_id'];

    protected array $visible = ['id', 'user_id', 'city_id', 'vehicle_type', 'vehicle_identifier', 'vehicle_test_valid', 'insurance_valid', 'created_at'];

    public function query(): Builder
    {
        return parent::query()->with(['city:id,name', 'user:id,name']);
    }

    public function present(Model $row): array
    {
        return parent::present($row) + ['city_name' => $row->city?->name, 'user_name' => $row->user?->name];
    }
}
