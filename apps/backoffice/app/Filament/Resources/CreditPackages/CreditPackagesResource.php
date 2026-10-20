<?php

namespace App\Filament\Resources\CreditPackages;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for CreditPackages. Data is loaded from the domain gRPC API, not a local database.
 */
class CreditPackagesResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'CreditPackages';

    public static function getPages(): array
    {
        return [];
    }
}
