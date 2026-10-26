<?php

namespace App\Staff\Resources;

use App\Models\CargoType;

final class CargoTypesResource extends StaffResource
{
    protected string $model = CargoType::class;

    protected array $searchable = ['name', 'slug'];

    protected array $sortable = ['name', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = ['is_active'];

    protected array $visible = ['id', 'name', 'slug', 'is_active', 'sort_order'];

    protected array $writable = ['name', 'slug', 'is_active', 'sort_order'];
}
