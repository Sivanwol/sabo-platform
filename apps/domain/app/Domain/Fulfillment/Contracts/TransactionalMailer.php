<?php

namespace App\Domain\Fulfillment\Contracts;

use App\Models\FulfillmentExport;

interface TransactionalMailer
{
    public function sendFulfillmentExport(FulfillmentExport $export): void;
}
