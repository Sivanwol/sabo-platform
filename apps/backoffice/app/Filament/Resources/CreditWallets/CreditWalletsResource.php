<?php

namespace App\Filament\Resources\CreditWallets;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for CreditWallets. Data is loaded from the domain gRPC API, not a local database.
 */
class CreditWalletsResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'CreditWallets';

    public static function getPages(): array
    {
        return [];
    }
}
