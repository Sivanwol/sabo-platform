<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Support\Str;

class AdvertiserDescriptionHtml
{
    /**
     * @var array<string, string>
     */
    private const ALLOWED_TAGS = [
        'b' => 'strong',
        'br' => 'br',
        'em' => 'em',
        'i' => 'em',
        'li' => 'li',
        'ol' => 'ol',
        'p' => 'p',
        'strong' => 'strong',
        'u' => 'u',
        'ul' => 'ul',
    ];

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="advertiser-description-root">'.$html.'</div></body></html>',
            LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('advertiser-description-root');

        if (! $root instanceof DOMElement) {
            return null;
        }

        $clean = '';

        foreach ($root->childNodes as $child) {
            $clean .= self::sanitizeNode($child);
        }

        $clean = Str::of($clean)
            ->replaceMatches('/(?:<p><\/p>)+/', '')
            ->trim()
            ->toString();

        return $clean === '' ? null : $clean;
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

        return "<{$allowedTag}>{$children}</{$allowedTag}>";
    }
}
