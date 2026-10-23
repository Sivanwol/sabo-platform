<?php

namespace App\Staff\Resources;

use App\Models\CreditPackage;
use Illuminate\Database\Eloquent\Model;

final class CreditPackagesResource extends StaffResource
{
    protected string $model = CreditPackage::class;

    protected array $searchable = ['name'];

    protected array $sortable = ['id', 'name', 'credits', 'amount_minor', 'sort_order', 'created_at'];

    protected array $filterable = ['is_active', 'currency'];

    protected array $visible = ['id', 'name', 'credits', 'amount_minor', 'currency', 'is_active', 'sort_order', 'created_at'];

    protected array $writable = ['name', 'credits', 'amount_minor', 'currency', 'is_active', 'sort_order'];

    public function rules(?Model $row): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'min:1'],
            'amount_minor' => ['nullable', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:65535'],
        ];
    }
}
