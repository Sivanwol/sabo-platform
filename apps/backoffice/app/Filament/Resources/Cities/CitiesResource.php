<?php

namespace App\Filament\Resources\Cities;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for Cities. Data is loaded from the domain gRPC API, not a local database.
 */
class CitiesResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'Cities';

    public static function getPages(): array
    {
        return [];
    }
}
