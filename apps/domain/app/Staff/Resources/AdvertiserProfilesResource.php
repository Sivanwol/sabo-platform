<?php

namespace App\Staff\Resources;

use App\Models\AdvertiserProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class AdvertiserProfilesResource extends ReadOnlyStaffResource
{
    protected string $model = AdvertiserProfile::class;

    protected array $searchable = ['display_name', 'street'];

    protected array $sortable = ['display_name', 'advertiser_type', 'created_at'];

    protected array $filterable = ['advertiser_type', 'city_id', 'category_id'];

    protected array $visible = ['id', 'user_id', 'display_name', 'advertiser_type', 'city_id', 'category_id', 'street', 'building_number', 'created_at'];

    public function query(): Builder
    {
        return parent::query()->with('city:id,name');
    }

    public function present(Model $row): array
    {
        return parent::present($row) + ['city_name' => $row->city?->name];
    }
}
