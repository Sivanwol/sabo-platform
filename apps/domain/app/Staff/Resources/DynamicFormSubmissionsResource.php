<?php

namespace App\Staff\Resources;

use App\Models\DynamicFormSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class DynamicFormSubmissionsResource extends StaffResource
{
    protected string $model = DynamicFormSubmission::class;

    protected array $sortable = ['id', 'status', 'created_at'];

    protected array $filterable = ['status', 'dynamic_form_id'];

    protected array $visible = ['id', 'dynamic_form_id', 'applicant_lead_id', 'answers', 'meta', 'status', 'created_at'];

    protected bool $readOnly = true;

    public function query(): Builder
    {
        return parent::query()->with('dynamicForm:id,name');
    }

    public function present(Model $row): array
    {
        return parent::present($row) + ['form_name' => $row->dynamicForm?->name];
    }
}
