<?php

namespace App\Domain\Bots;

use App\Domain\Bots\Contracts\AdCopyGenerator;
use App\Enums\VehicleType;
use App\Models\PublishedAd;
use Illuminate\Support\Str;

class HebrewAdCopyGenerator implements AdCopyGenerator
{
    public function improve(PublishedAd $publishedAd): string
    {
        $publishedAd->loadMissing(['advertiserProfile', 'city']);

        $vehicleText = collect($publishedAd->allowed_vehicle_types ?? [])
            ->filter()
            ->map(fn (string $vehicle): string => VehicleType::tryFrom($vehicle)?->label() ?? $vehicle)
            ->implode(' / ');

        $location = $publishedAd->city?->name;
        $pickupItems = collect($publishedAd->pickup_items ?? [])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(function (array $item): ?string {
                $name = filled($item['name'] ?? null) ? (string) $item['name'] : null;

                if ($name === null) {
                    return null;
                }

                $parts = [$name];

                if (filled($item['quantity'] ?? null)) {
                    $parts[] = (string) $item['quantity'];
                }

                if (filled($item['weight_kg'] ?? null)) {
                    $parts[] = ((string) $item['weight_kg']).' ק״ג';
                }

                return implode(', ', $parts);
            })
            ->filter()
            ->values()
            ->all();
        $destinations = collect($publishedAd->destinations ?? [])
            ->filter(fn (mixed $destination): bool => is_array($destination))
            ->map(fn (array $destination): ?string => filled($destination['address'] ?? null) ? (string) $destination['address'] : null)
            ->filter()
            ->values()
            ->all();

        if ($destinations === [] && filled($publishedAd->destination_address)) {
            $destinations = [$publishedAd->destination_address];
        }

        $lines = [
            trim($publishedAd->title) !== '' ? $publishedAd->title : __('platform.copy.default_ad_title'),
            __('platform.copy.ad_advertiser', ['advertiser' => $publishedAd->advertiserProfile?->display_name ?? __('platform.board.unknown_advertiser')]),
            filled($location) ? __('platform.copy.ad_location', ['location' => $location]) : null,
            filled($publishedAd->pickup_address) ? __('platform.copy.ad_pickup', ['address' => $publishedAd->pickup_address]) : null,
            count($destinations) > 1
                ? __('platform.copy.ad_destinations', ['destinations' => implode('; ', $destinations)])
                : (isset($destinations[0]) ? __('platform.copy.ad_destination', ['address' => $destinations[0]]) : null),
            $pickupItems !== [] ? __('platform.copy.ad_pickup_items', ['items' => implode('; ', $pickupItems)]) : null,
            filled($publishedAd->total_pickup_weight_kg)
                ? __('platform.copy.ad_total_weight', ['weight' => (float) $publishedAd->total_pickup_weight_kg])
                : null,
            count($destinations) > 1 ? __('platform.copy.ad_multiple_destinations') : null,
            filled($vehicleText) ? __('platform.copy.ad_vehicle_types', ['vehicles' => $vehicleText]) : null,
            Str::of($publishedAd->body)->squish()->limit(180, ''),
            __('platform.copy.ad_apply'),
        ];

        return collect($lines)
            ->filter()
            ->unique()
            ->implode("\n");
    }
}
