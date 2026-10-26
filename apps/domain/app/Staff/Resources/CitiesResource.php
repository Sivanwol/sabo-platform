<?php

namespace App\Staff\Resources;

use App\Models\City;

final class CitiesResource extends StaffResource
{
    protected string $model = City::class;

    protected array $searchable = ['name', 'slug'];

    protected array $sortable = ['id', 'name', 'status', 'created_at'];

    protected array $filterable = ['status'];

    protected array $visible = ['id', 'name', 'slug', 'status', 'created_at'];

    protected array $writable = ['name', 'slug', 'status'];
}
