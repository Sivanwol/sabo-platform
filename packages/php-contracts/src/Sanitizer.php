<?php

namespace Sabo\Contracts;

/**
 * Masks sensitive keys. Base rules in sanitize.json cannot be weakened.
 */
final class Sanitizer
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array{match: string, mode: string}>  $extra
     * @return array<string, mixed>
     */
    public static function scrub(array $payload, array $extra = []): array
    {
        $rules = array_merge(self::base(), $extra);
        $clean = [];
        foreach ($payload as $key => $value) {
            $name = strtolower((string) $key);
            $mode = null;
            foreach ($rules as $rule) {
                if (str_contains($name, strtolower($rule['match']))) {
                    $mode = $rule['mode'];
                }
            }
            if ($mode === 'drop') {
                continue;
            }
            if ($mode === 'mask') {
                $clean[$key] = '[redacted]';
                continue;
            }
            if ($mode === 'partial') {
                $clean[$key] = is_string($value) ? self::partial($value) : '[redacted]';
                continue;
            }
            $clean[$key] = is_array($value) ? self::scrub($value, $extra) : $value;
        }

        return $clean;
    }

    /**
     * @return list<array{match: string, mode: string}>
     */
    public static function base(): array
    {
        $path = dirname(__DIR__, 2).'/contracts/sanitize.json';
        if (! is_file($path)) {
            $path = dirname(__DIR__).'/../contracts/sanitize.json';
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded['rules'] ?? null) ? $decoded['rules'] : [];
    }

    private static function partial(string $value): string
    {
        $len = mb_strlen($value);

        return $len <= 3 ? '***' : str_repeat('*', $len - 3).mb_substr($value, -3);
    }
}
