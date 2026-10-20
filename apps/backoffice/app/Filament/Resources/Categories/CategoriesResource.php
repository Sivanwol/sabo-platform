<?php

namespace App\Filament\Resources\Categories;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for Categories. Data is loaded from the domain gRPC API, not a local database.
 */
class CategoriesResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'Categories';

    public static function getPages(): array
    {
        return [];
    }
}
