<?php

namespace App\Grpc;

use App\Models\VehicleDuplicateReport;
use App\Staff\Settings\StaffSettingsGroups;
use App\Support\CurrentStaffActor;
use App\Support\StaffAuthorizer;
use Sabo\Contracts\Exceptions\NotFound;

/**
 * System screens beyond table CRUD. Settings read needs any staff role; every write needs admin and above.
 */
final class StaffSystemHandler
{
    public function __construct(
        private readonly StaffAuthorizer $staff = new StaffAuthorizer,
        private readonly StaffSettingsGroups $settings = new StaffSettingsGroups,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: string, status: string}
     */
    public function resolveVehicleDuplicate(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $report = VehicleDuplicateReport::query()->find((string) ($payload['id'] ?? '')) ?? throw new NotFound;

        $report->forceFill(['status' => 'resolved'])->save();
        $this->staff->log($actor, 'staff.vehicle_duplicate.resolved', $report, ['id' => (string) $report->getKey()]);

        return ['id' => (string) $report->getKey(), 'status' => 'resolved'];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{group: string, values: array<string, mixed>}
     */
    public function getSettings(array $payload): array
    {
        $this->staff->requireStaff(CurrentStaffActor::require());
        $group = (string) ($payload['group'] ?? '');

        return ['group' => $group, 'values' => $this->settings->get($group)];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{group: string, values: array<string, mixed>}
     */
    public function upsertSettings(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $group = (string) ($payload['group'] ?? '');
        $values = $this->settings->save($group, (array) ($payload['values'] ?? []), $actor);
        $this->staff->log($actor, 'staff.settings.saved', null, ['group' => $group]);

        return ['group' => $group, 'values' => $values];
    }
}
