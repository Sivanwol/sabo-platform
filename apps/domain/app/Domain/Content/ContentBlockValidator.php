<?php

namespace App\Domain\Content;

use App\Models\ContentPage;

/**
 * Validates and sanitizes Puck content JSON before draft save or publish.
 */
class ContentBlockValidator
{
    public const MAX_BLOCKS = 200;

    public const MAX_JSON_BYTES = 512 * 1024;

    /**
     * @var list<string>
     */
    private const ALLOWED_TYPES = ['Title', 'RichText', 'Image', 'YouTube', 'Bullets', 'Carousel', 'QA', 'Cta', 'Columns', 'Grid', 'Table'];

    /**
     * @var array<string, list<string>>
     */
    private const PROP_KEYS = [
        'Title' => ['id', 'text', 'level'],
        'RichText' => ['id', 'html'],
        'Image' => ['id', 'src', 'alt', 'caption'],
        'YouTube' => ['id', 'video_id', 'url', 'title'],
        'Bullets' => ['id', 'items'],
        'Carousel' => ['id', 'slides'],
        'QA' => ['id', 'items'],
        'Cta' => ['id', 'label', 'href', 'variant'],
        // Puck slot fields store nested blocks inline as prop arrays (not top-level zones).
        'Columns' => ['id', 'columns', 'left', 'center', 'right'],
        'Grid' => ['id', 'columns', 'rows'],
        'Table' => ['id', 'headers', 'rows', 'caption', 'look', 'textSize', 'textAlign', 'textWeight', 'borders', 'headerFill', 'rowStripe'],
    ];

    /**
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public function errors(array $content): array
    {
        $errors = [];
        $encoded = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($encoded === false || strlen($encoded) > self::MAX_JSON_BYTES) {
            return ['content exceeds the maximum allowed size.'];
        }

        if (! isset($content['content']) || ! is_array($content['content'])) {
            return ['content must be a Puck document with a content array'];
        }

        $allBlocks = $this->flatBlocks($content);

        if (count($allBlocks) > self::MAX_BLOCKS) {
            return ['content may contain at most '.self::MAX_BLOCKS.' blocks.'];
        }

        $h1Count = 0;

        foreach ($allBlocks as $index => $block) {
            if (! is_array($block)) {
                $errors[] = "Block {$index} is invalid.";

                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $props = is_array($block['props'] ?? null) ? $block['props'] : [];

            if (! in_array($type, self::ALLOWED_TYPES, true)) {
                $errors[] = "Block {$index} has unknown type {$type}.";

                continue;
            }

            $errors = [...$errors, ...$this->validateBlock($type, $props, $index, $h1Count)];
        }

        if ($h1Count > 1) {
            $errors[] = 'Only one H1 title is allowed per page.';
        }

        return $errors;
    }

    /**
     * Sanitize rich text HTML to an allowlist.
     */
    public function sanitizeHtml(string $html): string
    {
        return ContentRichTextHtml::sanitize($html);
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function sanitizeContent(array $content): array
    {
        return [
            'root' => ['props' => []],
            'content' => $this->sanitizeBlockList((array) ($content['content'] ?? [])),
            // Legacy DropZone map (slots are inline); keep if present so old drafts still round-trip.
            'zones' => $this->sanitizeZones(is_array($content['zones'] ?? null) ? $content['zones'] : []),
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array<string, mixed>>
     */
    private function flatBlocks(array $content): array
    {
        $blocks = [];
        $this->collectBlocks((array) ($content['content'] ?? []), $blocks);

        foreach ((array) ($content['zones'] ?? []) as $zoneBlocks) {
            if (! is_array($zoneBlocks)) {
                continue;
            }

            $this->collectBlocks($zoneBlocks, $blocks);
        }

        return $blocks;
    }

    /**
     * @param  list<mixed>  $list
     * @param  list<array<string, mixed>>  $out
     */
    private function collectBlocks(array $list, array &$out): void
    {
        foreach ($list as $block) {
            if (! is_array($block)) {
                continue;
            }

            $out[] = $block;
            $props = is_array($block['props'] ?? null) ? $block['props'] : [];

            foreach (['left', 'center', 'right'] as $slot) {
                if (is_array($props[$slot] ?? null)) {
                    $this->collectBlocks($props[$slot], $out);
                }
            }
        }
    }

    /**
     * @param  list<mixed>  $blocks
     * @return list<array{type: string, props: array<string, mixed>}>
     */
    private function sanitizeBlockList(array $blocks): array
    {
        $clean = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $props = is_array($block['props'] ?? null) ? $block['props'] : [];

            // Keep unknown types so errors() can reject them; only known types are scrubbed.
            if (! in_array($type, self::ALLOWED_TYPES, true)) {
                $clean[] = [
                    'type' => $type,
                    'props' => $props,
                ];

                continue;
            }

            $clean[] = [
                'type' => $type,
                'props' => $this->sanitizeProps($type, $props),
            ];
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $zones
     * @return array<string, list<array{type: string, props: array<string, mixed>}>>
     */
    private function sanitizeZones(array $zones): array
    {
        $clean = [];

        foreach ($zones as $key => $blocks) {
            if (! is_string($key) || $key === '' || ! is_array($blocks)) {
                continue;
            }

            $clean[$key] = $this->sanitizeBlockList($blocks);
        }

        return $clean;
    }

    public function youtubeId(string $url): ?string
    {
        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url) === 1) {
            return $url;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host)) {
            return null;
        }

        $host = strtolower($host);
        $allowed = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'];

        if (! in_array($host, $allowed, true)) {
            return null;
        }

        if ($host === 'youtu.be' || $host === 'www.youtu.be') {
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

            return preg_match('/^[a-zA-Z0-9_-]{11}$/', $path) === 1 ? $path : null;
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $id = (string) ($query['v'] ?? '');

        return preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) === 1 ? $id : null;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    private function sanitizeProps(string $type, array $props): array
    {
        $allowed = self::PROP_KEYS[$type] ?? [];
        $clean = [];

        foreach ($allowed as $key) {
            if (! array_key_exists($key, $props)) {
                continue;
            }

            $clean[$key] = $props[$key];
        }

        if ($type === 'RichText' && isset($clean['html'])) {
            $clean['html'] = $this->sanitizeHtml((string) $clean['html']);
        }

        if ($type === 'YouTube') {
            $id = (string) ($clean['video_id'] ?? '');
            $url = (string) ($clean['url'] ?? '');

            if ($id === '' && $url !== '') {
                $id = (string) ($this->youtubeId($url) ?? '');
            }

            $title = trim((string) ($clean['title'] ?? ''));
            $clean = array_filter([
                'id' => $clean['id'] ?? null,
                'video_id' => preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) === 1 ? $id : '',
                'title' => $title !== '' ? mb_substr($title, 0, 200) : null,
            ], fn (mixed $value): bool => $value !== null);
        }

        if ($type === 'Cta' && isset($clean['href'])) {
            $clean['href'] = ContentRichTextHtml::safeHref((string) $clean['href']) ?? '';
        }

        if ($type === 'Image' && isset($clean['src'])) {
            $clean['src'] = ContentRichTextHtml::safeImageSrc((string) $clean['src']) ?? '';
        }

        if ($type === 'Carousel' && isset($clean['slides']) && is_array($clean['slides'])) {
            $clean['slides'] = array_values(array_map(function (mixed $slide): array {
                if (! is_array($slide)) {
                    return ['src' => '', 'alt' => ''];
                }

                return [
                    'src' => ContentRichTextHtml::safeImageSrc((string) ($slide['src'] ?? '')) ?? '',
                    'alt' => (string) ($slide['alt'] ?? ''),
                    'caption' => (string) ($slide['caption'] ?? ''),
                ];
            }, $clean['slides']));
        }

        if ($type === 'Bullets' && isset($clean['items']) && is_array($clean['items'])) {
            $clean['items'] = array_values(array_map(function (mixed $item): array {
                return ['text' => is_array($item) ? (string) ($item['text'] ?? '') : ''];
            }, $clean['items']));
        }

        if ($type === 'QA' && isset($clean['items']) && is_array($clean['items'])) {
            $clean['items'] = array_values(array_map(function (mixed $item): array {
                if (! is_array($item)) {
                    return ['question' => '', 'answer' => ''];
                }

                return [
                    'question' => (string) ($item['question'] ?? ''),
                    'answer' => $this->sanitizeHtml((string) ($item['answer'] ?? '')),
                ];
            }, $clean['items']));
        }

        if ($type === 'Cta' && isset($clean['variant']) && ! in_array($clean['variant'], ['primary', 'secondary'], true)) {
            unset($clean['variant']);
        }

        if ($type === 'Title' && isset($clean['level']) && ! in_array($clean['level'], ['h1', 'h2', 'h3'], true)) {
            $clean['level'] = 'h2';
        }

        if ($type === 'Columns') {
            $clean['columns'] = in_array($clean['columns'] ?? null, ['2', '3'], true)
                ? (string) $clean['columns']
                : '2';

            foreach (['left', 'center', 'right'] as $slot) {
                $clean[$slot] = $this->sanitizeBlockList(is_array($clean[$slot] ?? null) ? $clean[$slot] : []);
            }
        }

        if ($type === 'Grid') {
            $clean['columns'] = in_array($clean['columns'] ?? null, ['2', '3', '4'], true)
                ? (string) $clean['columns']
                : '2';
            $clean['rows'] = in_array($clean['rows'] ?? null, ['1', '2', '3'], true)
                ? (string) $clean['rows']
                : '1';
        }

        if ($type === 'Table') {
            $clean['headers'] = $this->sanitizeTableCells($clean['headers'] ?? null);
            $clean['rows'] = $this->sanitizeTableRows($clean['rows'] ?? null, count($clean['headers']));
            $caption = trim((string) ($clean['caption'] ?? ''));
            if ($caption === '') {
                unset($clean['caption']);
            } else {
                $clean['caption'] = mb_substr($caption, 0, 200);
            }
            $clean['look'] = in_array($clean['look'] ?? null, ['default', 'striped', 'clean', 'strong'], true)
                ? (string) $clean['look']
                : 'default';
            $clean['textSize'] = in_array($clean['textSize'] ?? null, ['inherit', 'sm', 'md', 'lg'], true)
                ? (string) $clean['textSize']
                : 'inherit';
            $clean['textAlign'] = in_array($clean['textAlign'] ?? null, ['inherit', 'start', 'center'], true)
                ? (string) $clean['textAlign']
                : 'inherit';
            $clean['textWeight'] = in_array($clean['textWeight'] ?? null, ['inherit', 'normal', 'bold'], true)
                ? (string) $clean['textWeight']
                : 'inherit';

            foreach (['borders', 'headerFill', 'rowStripe'] as $key) {
                $clean[$key] = in_array($clean[$key] ?? null, ['inherit', 'on', 'off'], true)
                    ? (string) $clean[$key]
                    : 'inherit';
            }
        }

        return $clean;
    }

    /**
     * @return list<array{text: string}>
     */
    private function sanitizeTableCells(mixed $cells): array
    {
        if (! is_array($cells)) {
            return [['text' => '']];
        }

        $clean = [];

        foreach ($cells as $cell) {
            if (count($clean) >= 6) {
                break;
            }

            $clean[] = ['text' => is_array($cell) ? (string) ($cell['text'] ?? '') : ''];
        }

        return $clean === [] ? [['text' => '']] : $clean;
    }

    /**
     * @return list<array{cells: list<array{text: string}>}>
     */
    private function sanitizeTableRows(mixed $rows, int $columns): array
    {
        if (! is_array($rows)) {
            return [['cells' => array_fill(0, max(1, $columns), ['text' => ''])]];
        }

        $clean = [];
        $width = max(1, min(6, $columns));

        foreach ($rows as $row) {
            if (count($clean) >= 12) {
                break;
            }

            $cells = is_array($row) && is_array($row['cells'] ?? null) ? $row['cells'] : [];
            $padded = [];

            for ($i = 0; $i < $width; $i++) {
                $cell = $cells[$i] ?? null;
                $padded[] = ['text' => is_array($cell) ? (string) ($cell['text'] ?? '') : ''];
            }

            $clean[] = ['cells' => $padded];
        }

        return $clean === []
            ? [['cells' => array_fill(0, $width, ['text' => ''])]]
            : $clean;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateBlock(string $type, array $props, int $index, int &$h1Count): array
    {
        return match ($type) {
            'Title' => $this->validateTitle($props, $index, $h1Count),
            'RichText' => $this->validateRichText($props, $index),
            'Image' => $this->validateImage($props, $index),
            'YouTube' => $this->validateYouTube($props, $index),
            'Bullets' => $this->validateBullets($props, $index),
            'Carousel' => $this->validateCarousel($props, $index),
            'QA' => $this->validateQa($props, $index),
            'Cta' => $this->validateCta($props, $index),
            'Columns' => $this->validateColumns($props, $index),
            'Grid' => $this->validateGrid($props, $index),
            'Table' => $this->validateTable($props, $index),
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateTitle(array $props, int $index, int &$h1Count): array
    {
        $errors = [];
        $text = trim((string) ($props['text'] ?? ''));
        $level = (string) ($props['level'] ?? 'h2');

        if ($text === '') {
            $errors[] = "Title block {$index} needs text.";
        }

        if (! in_array($level, ['h1', 'h2', 'h3'], true)) {
            $errors[] = "Title block {$index} has an invalid level.";
        }

        if ($level === 'h1') {
            $h1Count++;
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateRichText(array $props, int $index): array
    {
        return trim(strip_tags((string) ($props['html'] ?? ''))) === ''
            ? ["Rich text block {$index} is empty."]
            : [];
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateImage(array $props, int $index): array
    {
        $errors = [];
        $src = trim((string) ($props['src'] ?? ''));

        if ($src === '' || ContentRichTextHtml::safeImageSrc($src) === null) {
            $errors[] = "Image block {$index} needs a safe https or relative image URL.";
        }

        if (trim((string) ($props['alt'] ?? '')) === '') {
            $errors[] = "Image block {$index} needs alt text.";
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateYouTube(array $props, int $index): array
    {
        $id = (string) ($props['video_id'] ?? '');
        $url = (string) ($props['url'] ?? '');

        if ($id === '' && $url !== '') {
            $id = (string) $this->youtubeId($url);
        }

        return preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) === 1
            ? []
            : ["YouTube block {$index} needs a valid YouTube URL."];
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateBullets(array $props, int $index): array
    {
        $items = array_values(array_filter((array) ($props['items'] ?? []), fn ($item): bool => is_array($item) && filled($item['text'] ?? null)));

        return $items === [] ? ["Bullets block {$index} needs at least one item."] : [];
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateCarousel(array $props, int $index): array
    {
        $slides = array_values(array_filter((array) ($props['slides'] ?? []), 'is_array'));
        $errors = [];

        if ($slides === []) {
            $errors[] = "Carousel block {$index} needs at least one slide.";
        }

        foreach ($slides as $slideIndex => $slide) {
            $src = trim((string) ($slide['src'] ?? ''));

            if ($src === '' || ContentRichTextHtml::safeImageSrc($src) === null) {
                $errors[] = "Carousel block {$index} slide {$slideIndex} needs a safe https or relative image URL.";
            }

            if (trim((string) ($slide['alt'] ?? '')) === '') {
                $errors[] = "Carousel block {$index} slide {$slideIndex} needs alt text.";
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateQa(array $props, int $index): array
    {
        $items = array_values(array_filter((array) ($props['items'] ?? []), 'is_array'));
        $errors = [];

        if ($items === []) {
            $errors[] = "Q&A block {$index} needs at least one question.";
        }

        if (count($items) > ContentPage::Q_AND_A_MAX) {
            $errors[] = 'Q&A blocks may have at most '.ContentPage::Q_AND_A_MAX.' items.';
        }

        foreach ($items as $itemIndex => $item) {
            if (trim((string) ($item['question'] ?? '')) === '' || trim((string) ($item['answer'] ?? '')) === '') {
                $errors[] = "Q&A block {$index} item {$itemIndex} needs a question and answer.";
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateCta(array $props, int $index): array
    {
        $errors = [];

        if (trim((string) ($props['label'] ?? '')) === '') {
            $errors[] = "CTA block {$index} needs a label.";
        }

        $href = trim((string) ($props['href'] ?? ''));

        if ($href === '' || ContentRichTextHtml::safeHref($href) === null) {
            $errors[] = "CTA block {$index} needs a safe link.";
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateColumns(array $props, int $index): array
    {
        return in_array($props['columns'] ?? null, ['2', '3'], true)
            ? []
            : ["Columns block {$index} needs 2 or 3 columns."];
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateGrid(array $props, int $index): array
    {
        $errors = [];

        if (! in_array($props['columns'] ?? null, ['2', '3', '4'], true)) {
            $errors[] = "Grid block {$index} needs 2, 3 or 4 columns.";
        }

        if (! in_array($props['rows'] ?? null, ['1', '2', '3'], true)) {
            $errors[] = "Grid block {$index} needs 1, 2 or 3 rows.";
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function validateTable(array $props, int $index): array
    {
        $headers = array_values(array_filter((array) ($props['headers'] ?? []), 'is_array'));
        $rows = array_values(array_filter((array) ($props['rows'] ?? []), 'is_array'));

        if ($headers === []) {
            return ["Table block {$index} needs at least one header."];
        }

        if ($rows === []) {
            return ["Table block {$index} needs at least one row."];
        }

        return [];
    }
}
