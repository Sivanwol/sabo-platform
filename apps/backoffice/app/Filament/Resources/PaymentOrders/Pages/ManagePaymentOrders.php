<?php

namespace App\Filament\Resources\PaymentOrders\Pages;

use App\Filament\ManageDomainRecords;
use App\Filament\Resources\PaymentOrders\PaymentOrdersResource;

class ManagePaymentOrders extends ManageDomainRecords
{
    protected static string $resource = PaymentOrdersResource::class;
}
