<?php

namespace App\Staff\Resources;

use App\Models\VehicleAddon;

final class VehicleAddonsResource extends StaffResource
{
    protected string $model = VehicleAddon::class;

    protected array $searchable = ['name', 'slug'];

    protected array $sortable = ['name', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = ['is_active'];

    protected array $visible = ['id', 'slug', 'name', 'description', 'is_active', 'sort_order'];

    protected array $writable = ['slug', 'name', 'description', 'is_active', 'sort_order'];
}
