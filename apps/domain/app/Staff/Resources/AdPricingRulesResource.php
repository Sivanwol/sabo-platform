<?php

namespace App\Staff\Resources;

use App\Models\AdPricingRule;

final class AdPricingRulesResource extends StaffResource
{
    protected string $model = AdPricingRule::class;

    protected array $searchable = ['key', 'label'];

    protected array $sortable = ['key', 'label', 'component', 'credits', 'is_active'];

    protected array $filterable = ['component', 'is_active'];

    protected array $visible = ['id', 'key', 'label', 'component', 'vehicle_type', 'ad_type_id', 'cargo_type_id', 'credits', 'is_active'];

    protected array $writable = ['key', 'label', 'component', 'vehicle_type', 'ad_type_id', 'cargo_type_id', 'credits', 'is_active'];
}
