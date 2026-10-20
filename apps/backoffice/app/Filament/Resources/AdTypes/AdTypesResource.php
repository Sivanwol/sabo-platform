<?php

namespace App\Filament\Resources\AdTypes;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for AdTypes. Data is loaded from the domain gRPC API, not a local database.
 */
class AdTypesResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'AdTypes';

    public static function getPages(): array
    {
        return [];
    }
}
