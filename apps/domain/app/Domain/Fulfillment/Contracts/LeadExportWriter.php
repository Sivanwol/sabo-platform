<?php

namespace App\Domain\Fulfillment\Contracts;

use App\Models\FulfillmentExport;
use App\Models\PublishedAd;

interface LeadExportWriter
{
    public function write(PublishedAd $publishedAd): FulfillmentExport;
}
