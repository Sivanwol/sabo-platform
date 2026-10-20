<?php

namespace App\Console\Commands;

use App\Domain\Files\FileStorage;
use Illuminate\Console\Command;

/**
 * Renews public signed URLs a few days before they expire. Never on request.
 */
class RefreshPublicFileUrls extends Command
{
    protected $signature = 'files:refresh-public-urls';

    protected $description = 'Renew expiring public file URLs and refresh the Redis cache';

    public function handle(FileStorage $storage): int
    {
        $renewed = $storage->refreshExpiringPublicUrls();
        $this->info("renewed {$renewed} public file urls");

        return self::SUCCESS;
    }
}
