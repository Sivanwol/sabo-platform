<?php

namespace App\Filament\Resources\MessageTemplates;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for MessageTemplates. Data is loaded from the domain gRPC API, not a local database.
 */
class MessageTemplatesResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'MessageTemplates';

    public static function getPages(): array
    {
        return [];
    }
}
