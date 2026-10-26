<?php

namespace App\Staff\Resources;

use App\Models\VehicleDuplicateReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only here. Resolving goes through StaffSystemService.ResolveVehicleDuplicate.
 */
final class VehicleDuplicateReportsResource extends StaffResource
{
    protected string $model = VehicleDuplicateReport::class;

    protected bool $readOnly = true;

    protected array $searchable = ['vehicle_identifier', 'attempting_phone', 'existing_phone', 'attemptingUser.email', 'existingUser.email'];

    protected array $sortable = ['id', 'vehicle_identifier', 'context', 'status', 'created_at'];

    protected array $filterable = ['status', 'context'];

    protected array $visible = ['id', 'vehicle_identifier', 'attempting_user_id', 'attempting_phone', 'existing_user_id', 'existing_phone', 'context', 'status', 'created_at'];

    public function query(): Builder
    {
        return VehicleDuplicateReport::query()->with(['attemptingUser:id,email', 'existingUser:id,email']);
    }

    public function present(Model $row): array
    {
        $out = parent::present($row);
        if ($row instanceof VehicleDuplicateReport) {
            $out['attempting_email'] = $row->attemptingUser?->email;
            $out['existing_email'] = $row->existingUser?->email;
        }

        return $out;
    }
}
