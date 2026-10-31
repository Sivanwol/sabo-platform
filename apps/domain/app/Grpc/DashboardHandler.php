<?php

namespace App\Grpc;

use App\Enums\AdvertiserType;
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
     *     weekly_total: int,
     *     private_customers: int,
     *     daily: list<array{date: string, total: int, businesses: int, private_customers: int, couriers: int}>
     * }
     */
    public function getUserStats(): array
    {
        $weekFrom = CarbonImmutable::now('Asia/Jerusalem')->startOfDay()->subDays(6)->utc();

        return [
            'total_users' => $this->nonStaff()->count(),
            'businesses' => $this->businesses()->count(),
            'couriers' => $this->couriers()->count(),
            'weekly_total' => $this->nonStaff()->where('created_at', '>=', $weekFrom)->count(),
            'private_customers' => $this->privateCustomers()->count(),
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
    private function businesses(): Builder
    {
        return $this->nonStaff()->where(function (Builder $query): void {
            $query->where('user_type', 'business')
                ->orWhere(function (Builder $inner): void {
                    $inner->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', self::BUSINESS_ROLE))
                        ->where(function (Builder $type): void {
                            $type->whereNull('user_type')->orWhere('user_type', '!=', 'private_person');
                        })
                        ->whereDoesntHave(
                            'advertiserProfile',
                            fn (Builder $profile): Builder => $profile->where('advertiser_type', AdvertiserType::PrivatePerson->value),
                        );
                });
        });
    }

    /**
     * @return Builder<User>
     */
    private function privateCustomers(): Builder
    {
        return $this->nonStaff()->where(function (Builder $query): void {
            $query->where('user_type', 'private_person')
                ->orWhereHas(
                    'advertiserProfile',
                    fn (Builder $profile): Builder => $profile->where('advertiser_type', AdvertiserType::PrivatePerson->value),
                );
        });
    }

    /**
     * @return Builder<User>
     */
    private function couriers(): Builder
    {
        return $this->nonStaff()->where(function (Builder $query): void {
            $query->where('user_type', 'shaliach')
                ->orWhereHas('roles', fn (Builder $roles): Builder => $roles->where('name', self::COURIER_ROLE));
        });
    }

    /**
     * @return list<array{date: string, total: int, businesses: int, private_customers: int, couriers: int}>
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
                'total' => $this->nonStaff()->whereBetween('created_at', [$from, $to])->count(),
                'businesses' => $this->businesses()->whereBetween('created_at', [$from, $to])->count(),
                'private_customers' => $this->privateCustomers()->whereBetween('created_at', [$from, $to])->count(),
                'couriers' => $this->couriers()->whereBetween('created_at', [$from, $to])->count(),
            ];
        }

        return $rows;
    }
}
