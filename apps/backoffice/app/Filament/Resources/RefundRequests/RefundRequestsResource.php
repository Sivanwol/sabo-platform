<?php

namespace App\Filament\Resources\RefundRequests;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for RefundRequests. Data is loaded from the domain gRPC API, not a local database.
 */
class RefundRequestsResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'RefundRequests';

    public static function getPages(): array
    {
        return [];
    }
}
