<?php

namespace App\Filament\Resources\PublishedAds;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for PublishedAds. Data is loaded from the domain gRPC API, not a local database.
 */
class PublishedAdsResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'PublishedAds';

    public static function getPages(): array
    {
        return [];
    }
}
