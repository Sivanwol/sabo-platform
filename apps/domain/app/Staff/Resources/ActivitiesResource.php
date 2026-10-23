<?php

namespace App\Staff\Resources;

use Spatie\Activitylog\Models\Activity;

final class ActivitiesResource extends StaffResource
{
    protected string $model = Activity::class;

    protected bool $readOnly = true;

    protected array $searchable = ['log_name', 'description', 'subject_type', 'event'];

    protected array $sortable = ['id', 'log_name', 'event', 'created_at'];

    protected array $filterable = ['event', 'log_name'];

    protected array $visible = ['id', 'log_name', 'description', 'event', 'subject_type', 'subject_id', 'causer_type', 'causer_id', 'properties', 'created_at'];
}
