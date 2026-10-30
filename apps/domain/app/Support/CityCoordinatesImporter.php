<?php

namespace App\Support;

use App\Models\City;

class CityCoordinatesImporter
{
    /**
     * @return array{updated: int, missing: int, skipped: int}
     */
    public function import(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return ['updated' => 0, 'missing' => 0, 'skipped' => 0];
        }

        $headers = fgetcsv($handle);

        if ($headers === false) {
            fclose($handle);

            return ['updated' => 0, 'missing' => 0, 'skipped' => 0];
        }

        $headers = array_map(fn (string $header): string => trim($header), $headers);
        $updated = 0;
        $missing = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $record = array_combine($headers, $row);

            if (! is_array($record)) {
                $skipped++;

                continue;
            }

            $name = trim((string) ($record['name'] ?? ''));
            $latitude = $this->latitude($record['latitude'] ?? null);
            $longitude = $this->longitude($record['longitude'] ?? null);

            if ($name === '' || $latitude === null || $longitude === null) {
                $skipped++;

                continue;
            }

            $affected = City::query()
                ->where('name', $name)
                ->update([
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ]);

            if ($affected === 0) {
                $missing++;

                continue;
            }

            $updated += $affected;
        }

        fclose($handle);

        return ['updated' => $updated, 'missing' => $missing, 'skipped' => $skipped];
    }

    private function latitude(mixed $value): ?float
    {
        $float = $this->numeric($value);

        if ($float === null || $float < -90 || $float > 90) {
            return null;
        }

        return $float;
    }

    private function longitude(mixed $value): ?float
    {
        $float = $this->numeric($value);

        if ($float === null || $float < -180 || $float > 180) {
            return null;
        }

        return $float;
    }

    private function numeric(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}
