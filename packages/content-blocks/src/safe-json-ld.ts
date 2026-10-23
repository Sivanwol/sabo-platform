/**
 * Escape JSON for embedding inside a <script type="application/ld+json"> tag.
 * Prevents </script> breakout and U+2028/U+2029 line-separator issues.
 */
export function safeJsonLd(value: unknown): string {
    return JSON.stringify(value)
        .replace(/</g, '\\u003c')
        .replace(/>/g, '\\u003e')
        .replace(/&/g, '\\u0026')
        .replace(/\u2028/g, '\\u2028')
        .replace(/\u2029/g, '\\u2029');
}
