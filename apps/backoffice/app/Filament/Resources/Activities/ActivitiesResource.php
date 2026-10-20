<?php

namespace App\Filament\Resources\Activities;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for Activities. Data is loaded from the domain gRPC API, not a local database.
 */
class ActivitiesResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'Activities';

    public static function getPages(): array
    {
        return [];
    }
}
