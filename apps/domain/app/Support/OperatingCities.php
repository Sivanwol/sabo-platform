<?php

namespace App\Support;

class OperatingCities
{
    /**
     * Build the courier operating-city list with the residential city forced to
     * the first position.
     *
     * The residential city is non-removable: even when the client omits it or
     * tries to drop it, it is re-added as the first entry. The remaining
     * selected cities follow in their given order, de-duplicated, and the whole
     * list is capped to the vehicle-derived limit.
     *
     * @param  array<int, mixed>  $selected
     * @return array<int, int>
     */
    public static function withResidentialFirst(?int $residentialCityId, array $selected, int $limit): array
    {
        $ids = collect($selected)
            ->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0);

        if ($residentialCityId !== null && $residentialCityId > 0) {
            $ids = $ids->prepend($residentialCityId);
        }

        return $ids
            ->unique()
            ->take(max($limit, 1))
            ->values()
            ->all();
    }
}
