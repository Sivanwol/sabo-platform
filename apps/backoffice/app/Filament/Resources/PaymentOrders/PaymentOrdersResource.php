<?php

namespace App\Filament\Resources\PaymentOrders;

use App\Filament\ListsFromDomain;
use Filament\Resources\Resource;

/**
 * Staff screen for PaymentOrders. Data is loaded from the domain gRPC API, not a local database.
 */
class PaymentOrdersResource extends Resource
{
    use ListsFromDomain;

    protected static ?string $navigationLabel = 'PaymentOrders';

    public static function getPages(): array
    {
        return [];
    }
}
