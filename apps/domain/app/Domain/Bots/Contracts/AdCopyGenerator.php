<?php

namespace App\Domain\Bots\Contracts;

use App\Models\PublishedAd;

interface AdCopyGenerator
{
    public function improve(PublishedAd $publishedAd): string;
}
