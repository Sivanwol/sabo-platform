<?php

namespace App\Domain\Publishing;

use App\Models\PublishedAd;
use App\Models\User;
use App\Support\CourierVehicleAddonMatcher;
use Illuminate\Database\Eloquent\Builder;

class MatchingCourierNotifier
{
    public function notify(PublishedAd $publishedAd): void
    {
        $publishedAd->loadMissing('pickupLocations.cityRecord');
        $requiredAddons = $publishedAd->required_vehicle_addons ?? [];

        User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['delivery_user', 'courier']))
            ->whereHas('courierProfile', function (Builder $query) use ($publishedAd, $requiredAddons): void {
                $query->where(function (Builder $query) use ($publishedAd, $requiredAddons): void {
                    $query
                        ->where(function (Builder $query) use ($publishedAd, $requiredAddons): void {
                            $query->whereIn('vehicle_type', $publishedAd->allowed_vehicle_types ?? []);

                            if ($requiredAddons !== []) {
                                $query->whereRaw('1 = 0');
                            }
                        })
                        ->orWhereHas('vehicles', fn (Builder $query): Builder => app(CourierVehicleAddonMatcher::class)->constrainVehicleQuery(
                            $query,
                            $publishedAd->allowed_vehicle_types ?? [],
                            $requiredAddons,
                        ));
                });
            })
            ->limit(100)
            ->pluck('id');
    }
}
