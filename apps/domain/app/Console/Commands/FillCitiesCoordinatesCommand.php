<?php

namespace App\Console\Commands;

use App\Support\CityCoordinatesImporter;
use Illuminate\Console\Command;

class FillCitiesCoordinatesCommand extends Command
{
    protected $signature = 'cities:fill-coordinates
        {--path= : UTF-8 CSV with name, latitude, longitude columns}';

    protected $description = 'Fill city latitude/longitude from israel-cities-coords.csv by matching name';

    public function handle(CityCoordinatesImporter $importer): int
    {
        $path = (string) ($this->option('path') ?: database_path('seeders/data/israel-cities-coords.csv'));

        if (! is_file($path)) {
            $this->error("Coordinates file not found: {$path}");

            return self::FAILURE;
        }

        $result = $importer->import($path);

        $this->info("Updated {$result['updated']} city row(s).");

        if ($result['missing'] > 0) {
            $this->warn("No matching city for {$result['missing']} CSV row(s).");
        }

        if ($result['skipped'] > 0) {
            $this->warn("Skipped {$result['skipped']} invalid CSV row(s).");
        }

        return self::SUCCESS;
    }
}
