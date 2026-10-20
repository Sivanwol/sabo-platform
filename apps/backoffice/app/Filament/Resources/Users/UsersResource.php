<?php

namespace App\Filament\Resources\Users;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for Users. Data is loaded from the domain gRPC API, not a local database.
 */
class UsersResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'Users';

    public static function getPages(): array
    {
        return [];
    }
}
