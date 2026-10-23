<?php

namespace App\Staff\Resources;

use App\Models\AdType;

final class AdTypesResource extends StaffResource
{
    protected string $model = AdType::class;

    protected array $searchable = ['name', 'slug'];

    protected array $sortable = ['name', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = ['is_active', 'is_public', 'kind'];

    protected array $visible = ['id', 'name', 'slug', 'kind', 'is_active', 'is_public', 'sort_order'];

    protected array $writable = ['name', 'slug', 'kind', 'is_active', 'is_public', 'sort_order'];
}
