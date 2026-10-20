<?php

namespace App\Support;

use App\Models\City;
use Illuminate\Support\Str;

class CityImporter
{
    /**
     * @return array{imported: int, skipped: int}
     */
    public function import(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return ['imported' => 0, 'skipped' => 0];
        }

        $headers = fgetcsv($handle);
        $imported = 0;
        $skipped = 0;

        if ($headers === false) {
            fclose($handle);

            return ['imported' => 0, 'skipped' => 0];
        }

        $headers = array_map(fn (string $header): string => $this->decode($header), $headers);

        while (($row = fgetcsv($handle)) !== false) {
            $record = array_combine($headers, array_map(fn (string $value): string => $this->decode($value), $row));

            if (! is_array($record)) {
                $skipped++;

                continue;
            }

            $nationalCode = trim((string) ($record['סמל_ישוב'] ?? ''));
            $name = trim((string) ($record['שם_ישוב'] ?? ''));

            if ($nationalCode === '' || $name === '') {
                $skipped++;

                continue;
            }

            City::query()->updateOrCreate(
                ['national_code' => $nationalCode],
                [
                    'name' => $name,
                    'slug' => Str::slug($name.'-'.$nationalCode),
                    'status' => 'active',
                ],
            );

            $imported++;
        }

        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private function decode(string $value): string
    {
        return iconv('CP1255', 'UTF-8//IGNORE', $value) ?: '';
    }
}
