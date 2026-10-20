<?php

namespace App\Filament\Resources\FulfillmentExports;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for FulfillmentExports. Data is loaded from the domain gRPC API, not a local database.
 */
class FulfillmentExportsResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'FulfillmentExports';

    public static function getPages(): array
    {
        return [];
    }
}
