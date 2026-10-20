<?php

namespace Sabo\Contracts;

/**
 * Turns values into log summaries. Lists become type, count, first id and last id.
 */
final class LogSummary
{
    /**
     * Summarize a value for a log line.
     */
    public static function of(mixed $value): mixed
    {
        if (! is_array($value)) {
            return is_string($value) ? mb_substr($value, 0, 64) : $value;
        }

        if ($value === []) {
            return ['type' => 'list', 'count' => 0, 'first_id' => null, 'last_id' => null];
        }

        $list = array_is_list($value);
        if (! $list) {
            return ['type' => 'object', 'keys' => count($value)];
        }

        $ids = [];
        $type = 'item';
        foreach ($value as $item) {
            if (is_array($item)) {
                $type = (string) ($item['type'] ?? $type);
                $ids[] = $item['id'] ?? null;
            } elseif (is_object($item) && isset($item->id)) {
                $type = $item::class;
                $ids[] = $item->id;
            } else {
                $ids[] = is_scalar($item) ? $item : null;
            }
        }

        return [
            'type' => $type,
            'count' => count($value),
            'first_id' => $ids[0] ?? null,
            'last_id' => $ids[array_key_last($ids)] ?? null,
        ];
    }
}
