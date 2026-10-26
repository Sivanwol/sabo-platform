const UNSAFE_SCHEME = /^(javascript|data|vbscript):/i;

/**
 * Second-line defense for block href/src values already validated server-side.
 * Returns undefined when the value must not be rendered as a navigable URL.
 */
export function safeHref(
    value: string | null | undefined,
    kind: 'link' | 'image' = 'link',
): string | undefined {
    const href = (value ?? '').trim();

    if (href === '' || UNSAFE_SCHEME.test(href)) {
        return undefined;
    }

    if (href.startsWith('/') || href.startsWith('#')) {
        if (/[\s\\]/.test(href)) {
            return undefined;
        }

        return href;
    }

    try {
        const url = new URL(href);
        const protocol = url.protocol.toLowerCase();

        if (kind === 'image') {
            return protocol === 'https:' ? href : undefined;
        }

        if (
            protocol === 'https:' ||
            protocol === 'http:' ||
            protocol === 'mailto:' ||
            protocol === 'tel:'
        ) {
            return href;
        }
    } catch {
        return undefined;
    }

    return undefined;
}
