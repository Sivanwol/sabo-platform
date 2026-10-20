<?php

namespace App\Filament\Resources\AdvertiserProfiles;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for AdvertiserProfiles. Data is loaded from the domain gRPC API, not a local database.
 */
class AdvertiserProfilesResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'AdvertiserProfiles';

    public static function getPages(): array
    {
        return [];
    }
}
