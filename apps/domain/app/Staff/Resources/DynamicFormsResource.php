<?php

namespace App\Staff\Resources;

use App\Models\DynamicForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class DynamicFormsResource extends StaffResource
{
    protected string $model = DynamicForm::class;

    protected array $searchable = ['name', 'slug'];

    protected array $sortable = ['id', 'name', 'slug', 'status', 'created_at'];

    protected array $filterable = ['status', 'context'];

    protected array $visible = ['id', 'advertiser_profile_id', 'published_ad_id', 'name', 'slug', 'context', 'schema', 'status', 'created_at'];

    protected array $writable = ['advertiser_profile_id', 'published_ad_id', 'name', 'slug', 'context', 'schema', 'status'];

    public function rules(?Model $row): array
    {
        return [
            'advertiser_profile_id' => ['nullable', 'integer', 'exists:advertiser_profiles,id'],
            'published_ad_id' => ['nullable', 'uuid', 'exists:published_ads,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('dynamic_forms', 'slug')->ignore($row?->getKey())],
            'context' => ['required', 'string', 'max:50'],
            'schema' => ['present', 'array'],
            'status' => ['required', 'string', 'max:25'],
        ];
    }
}
