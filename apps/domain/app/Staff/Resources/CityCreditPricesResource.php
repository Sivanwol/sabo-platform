<?php

namespace App\Staff\Resources;

use App\Models\CityCreditPrice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class CityCreditPricesResource extends StaffResource
{
    protected string $model = CityCreditPrice::class;

    protected array $sortable = ['id', 'pickup_credits', 'dropoff_credits'];

    protected array $visible = ['id', 'city_id', 'pickup_credits', 'dropoff_credits'];

    protected array $writable = ['city_id', 'pickup_credits', 'dropoff_credits'];

    public function query(): Builder
    {
        return parent::query()->with('city:id,name');
    }

    public function present(Model $row): array
    {
        return parent::present($row) + ['city_name' => $row->city?->name];
    }
}
