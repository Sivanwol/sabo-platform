<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class CourierVehicleAddonMatcher
{
    /**
     * @param  array<int, mixed>  $vehicleAddons
     * @param  array<int, mixed>  $requiredAddons
     */
    public function hasAllRequiredAddons(array $vehicleAddons, array $requiredAddons): bool
    {
        $available = collect($vehicleAddons)
            ->map(fn (mixed $slug): string => (string) $slug)
            ->filter()
            ->values();

        return collect($requiredAddons)
            ->map(fn (mixed $slug): string => (string) $slug)
            ->filter()
            ->every(fn (string $slug): bool => $available->contains($slug));
    }

    /**
     * @param  array<int, string>  $vehicleTypes
     * @param  array<int, string>  $requiredAddons
     */
    public function constrainVehicleQuery(Builder $query, array $vehicleTypes, array $requiredAddons): Builder
    {
        $query->whereIn('vehicle_type', $vehicleTypes);

        foreach ($requiredAddons as $addon) {
            $query->whereJsonContains('vehicle_addons', $addon);
        }

        return $query;
    }
}
