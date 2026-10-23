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
    private const ALLOWED_TYPES = ['Title', 'RichText', 'Image', 'YouTube', 'Bullets', 'Carousel', 'QA', 'Cta'];

    /**
     * @var array<string, list<string>>
     */
    private const PROP_KEYS = [
        'Title' => ['id', 'text', 'level'],
        'RichText' => ['id', 'html'],
        'Image' => ['id', 'src', 'alt', 'caption'],
        'YouTube' => ['id', 'video_id', 'url'],
        'Bullets' => ['id', 'items'],
        'Carousel' => ['id', 'slides'],
        'QA' => ['id', 'items'],
        'Cta' => ['id', 'label', 'href', 'variant'],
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

        if (count($content['content']) > self::MAX_BLOCKS) {
            return ['content may contain at most '.self::MAX_BLOCKS.' blocks.'];
        }

        $h1Count = 0;

        foreach ($content['content'] as $index => $block) {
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
        $blocks = [];

        foreach ((array) ($content['content'] ?? []) as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $props = is_array($block['props'] ?? null) ? $block['props'] : [];

            // Keep unknown types so errors() can reject them; only known types are scrubbed.
            if (! in_array($type, self::ALLOWED_TYPES, true)) {
                $blocks[] = [
                    'type' => $type,
                    'props' => $props,
                ];

                continue;
            }

            $blocks[] = [
                'type' => $type,
                'props' => $this->sanitizeProps($type, $props),
            ];
        }

        return [
            'root' => ['props' => []],
            'content' => $blocks,
            'zones' => [],
        ];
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

            $clean = array_filter([
                'id' => $clean['id'] ?? null,
                'video_id' => preg_match('/^[a-zA-Z0-9_-]{11}$/', $id) === 1 ? $id : '',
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
                    'answer' => (string) ($item['answer'] ?? ''),
                ];
            }, $clean['items']));
        }

        if ($type === 'Cta' && isset($clean['variant']) && ! in_array($clean['variant'], ['primary', 'secondary'], true)) {
            unset($clean['variant']);
        }

        if ($type === 'Title' && isset($clean['level']) && ! in_array($clean['level'], ['h1', 'h2', 'h3'], true)) {
            $clean['level'] = 'h2';
        }

        return $clean;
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
}
