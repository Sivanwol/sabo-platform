<?php

namespace App\Enums;

enum DriverLicenseType: string
{
    case None = 'none';
    case A2 = 'a2';
    case A1 = 'a1';
    case A = 'a';
    case B = 'b';
    case C1 = 'c1';
    case C = 'c';
    case CPlusE = 'c_plus_e';

    public function label(): string
    {
        return __('vehicles.licenses.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }

    /**
     * @param  array<int, mixed>|null  $licenses
     * @return array<int, string>
     */
    public static function normalize(?array $licenses): array
    {
        $values = collect($licenses ?? [])
            ->map(fn (mixed $license): string => (string) $license)
            ->filter(fn (string $license): bool => self::tryFrom($license) instanceof self)
            ->unique()
            ->values();

        $realLicenses = $values
            ->reject(fn (string $license): bool => $license === self::None->value)
            ->values();

        if ($realLicenses->isNotEmpty()) {
            return $realLicenses->all();
        }

        return $values->all();
    }
}
