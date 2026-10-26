<?php

namespace App\Grpc;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Staff homepage statistics. Staff roles are never counted.
 */
final class DashboardHandler
{
    private const STAFF_ROLES = ['super_admin', 'admin', 'operator'];

    private const BUSINESS_ROLE = 'advertiser_user';

    private const COURIER_ROLE = 'delivery_user';

    /**
     * Totals and a 7-day signup series for non-staff users.
     *
     * @return array{
     *     total_users: int,
     *     businesses: int,
     *     couriers: int,
     *     daily: list<array{date: string, businesses: int, couriers: int}>
     * }
     */
    public function getUserStats(): array
    {
        return [
            'total_users' => $this->nonStaff()->count(),
            'businesses' => $this->nonStaffWithRole(self::BUSINESS_ROLE)->count(),
            'couriers' => $this->nonStaffWithRole(self::COURIER_ROLE)->count(),
            'daily' => $this->dailySignups(),
        ];
    }

    /**
     * @return Builder<User>
     */
    private function nonStaff(): Builder
    {
        return User::query()
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->whereIn('name', self::STAFF_ROLES));
    }

    /**
     * @return Builder<User>
     */
    private function nonStaffWithRole(string $role): Builder
    {
        return $this->nonStaff()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', $role));
    }

    /**
     * @return list<array{date: string, businesses: int, couriers: int}>
     */
    private function dailySignups(): array
    {
        $today = CarbonImmutable::now('Asia/Jerusalem')->startOfDay();
        $rows = [];

        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $today->subDays($offset);
            $next = $day->addDay();
            // Compare in UTC: day bounds are Asia/Jerusalem midnights.
            $from = $day->utc();
            $to = $next->utc();
            $rows[] = [
                'date' => $day->toDateString(),
                'businesses' => $this->nonStaffWithRole(self::BUSINESS_ROLE)
                    ->whereBetween('created_at', [$from, $to])
                    ->count(),
                'couriers' => $this->nonStaffWithRole(self::COURIER_ROLE)
                    ->whereBetween('created_at', [$from, $to])
                    ->count(),
            ];
        }

        return $rows;
    }
}
