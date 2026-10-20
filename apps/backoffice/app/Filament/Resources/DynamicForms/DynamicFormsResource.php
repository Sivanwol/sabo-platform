<?php

namespace App\Filament\Resources\DynamicForms;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for DynamicForms. Data is loaded from the domain gRPC API, not a local database.
 */
class DynamicFormsResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'DynamicForms';

    public static function getPages(): array
    {
        return [];
    }
}
