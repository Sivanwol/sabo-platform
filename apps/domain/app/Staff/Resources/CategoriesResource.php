<?php

namespace App\Staff\Resources;

use App\Models\Category;

final class CategoriesResource extends StaffResource
{
    protected string $model = Category::class;

    protected array $searchable = ['name', 'slug'];

    protected array $sortable = ['name', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = ['is_active'];

    protected array $visible = ['id', 'name', 'slug', 'icon_key', 'color_key', 'is_active', 'sort_order'];

    protected array $writable = ['name', 'slug', 'icon_key', 'color_key', 'is_active', 'sort_order'];
}
