<?php

namespace App\Domain\Content;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Support\Str;

/**
 * DOM allowlist sanitizer for CMS rich-text blocks.
 */
class ContentRichTextHtml
{
    /**
     * @var array<string, string>
     */
    private const ALLOWED_TAGS = [
        'a' => 'a',
        'b' => 'strong',
        'blockquote' => 'blockquote',
        'br' => 'br',
        'em' => 'em',
        'h2' => 'h2',
        'h3' => 'h3',
        'i' => 'em',
        'li' => 'li',
        'ol' => 'ol',
        'p' => 'p',
        'strong' => 'strong',
        'u' => 'u',
        'ul' => 'ul',
    ];

    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="content-rich-text-root">'.$html.'</div></body></html>',
            LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('content-rich-text-root');

        if (! $root instanceof DOMElement) {
            return '';
        }

        $clean = '';

        foreach ($root->childNodes as $child) {
            $clean .= self::sanitizeNode($child);
        }

        return Str::of($clean)
            ->replaceMatches('/(?:<p><\/p>)+/', '')
            ->trim()
            ->toString();
    }

    private static function sanitizeNode(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return e($node->nodeValue ?? '');
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        if (in_array($tag, ['script', 'style'], true)) {
            return '';
        }

        $children = '';

        foreach ($node->childNodes as $child) {
            $children .= self::sanitizeNode($child);
        }

        $allowedTag = self::ALLOWED_TAGS[$tag] ?? null;

        if ($allowedTag === null) {
            return $children;
        }

        if ($allowedTag === 'br') {
            return '<br>';
        }

        if ($allowedTag === 'a') {
            $href = self::safeHref($node->getAttribute('href'));

            if ($href === null) {
                return $children;
            }

            return '<a href="'.e($href).'" rel="noopener noreferrer nofollow">'.$children.'</a>';
        }

        return "<{$allowedTag}>{$children}</{$allowedTag}>";
    }

    public static function safeHref(?string $href): ?string
    {
        $href = trim((string) $href);

        if ($href === '') {
            return null;
        }

        if (str_starts_with($href, '/') || str_starts_with($href, '#')) {
            if (preg_match('/[\s\\\\]/', $href) === 1) {
                return null;
            }

            return $href;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        if (! in_array($scheme, ['https', 'http', 'mailto', 'tel'], true)) {
            return null;
        }

        return $href;
    }

    public static function safeImageSrc(?string $src): ?string
    {
        $src = trim((string) $src);

        if ($src === '') {
            return null;
        }

        if (str_starts_with($src, '/')) {
            if (preg_match('/[\s\\\\]/', $src) === 1) {
                return null;
            }

            return $src;
        }

        $scheme = strtolower((string) parse_url($src, PHP_URL_SCHEME));

        return $scheme === 'https' ? $src : null;
    }
}
