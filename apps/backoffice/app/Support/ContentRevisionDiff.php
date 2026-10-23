<?php

namespace App\Support;

/**
 * Side-by-side comparison of two content revisions: changed SEO fields and a
 * per-position block status (added, removed, changed, same).
 */
final class ContentRevisionDiff
{
    /**
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     * @return array{seo: list<array{field: string, left: mixed, right: mixed}>, blocks: list<array{index: int, left: string|null, right: string|null, status: string}>}
     */
    public static function compare(array $left, array $right): array
    {
        $leftSeo = is_array($left['seo'] ?? null) ? $left['seo'] : [];
        $rightSeo = is_array($right['seo'] ?? null) ? $right['seo'] : [];

        $seo = [];
        foreach (array_unique([...array_keys($leftSeo), ...array_keys($rightSeo)]) as $field) {
            if (($leftSeo[$field] ?? null) !== ($rightSeo[$field] ?? null)) {
                $seo[] = ['field' => (string) $field, 'left' => $leftSeo[$field] ?? null, 'right' => $rightSeo[$field] ?? null];
            }
        }

        $leftBlocks = self::blocks($left);
        $rightBlocks = self::blocks($right);
        $blocks = [];
        for ($i = 0, $max = max(count($leftBlocks), count($rightBlocks)); $i < $max; $i++) {
            $l = isset($leftBlocks[$i]) ? (string) ($leftBlocks[$i]['type'] ?? '?') : null;
            $r = isset($rightBlocks[$i]) ? (string) ($rightBlocks[$i]['type'] ?? '?') : null;

            $blocks[] = [
                'index' => $i,
                'left' => $l,
                'right' => $r,
                'status' => match (true) {
                    $l === null => 'added',
                    $r === null => 'removed',
                    json_encode($leftBlocks[$i]) === json_encode($rightBlocks[$i]) => 'same',
                    default => 'changed',
                },
            ];
        }

        return ['seo' => $seo, 'blocks' => $blocks];
    }

    /**
     * @param  array<string, mixed>  $revision
     * @return list<array<string, mixed>>
     */
    private static function blocks(array $revision): array
    {
        $content = is_array($revision['content'] ?? null) ? $revision['content'] : [];

        return array_values(array_filter((array) ($content['content'] ?? []), 'is_array'));
    }
}
