<?php

namespace App\Filament\Resources\CourierProfiles;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for CourierProfiles. Data is loaded from the domain gRPC API, not a local database.
 */
class CourierProfilesResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'CourierProfiles';

    public static function getPages(): array
    {
        return [];
    }
}
