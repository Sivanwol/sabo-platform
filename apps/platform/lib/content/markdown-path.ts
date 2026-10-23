/**
 * Slug for a `/{slug}.md` request, or null when the path is not a CMS markdown URL.
 * Only one segment qualifies, so `/api/x.md` and `/a/b.md` are left alone.
 */
export function markdownSlug(pathname: string): string | null {
    const match = /^\/([^/]+)\.md$/.exec(pathname);

    if (!match) {
        return null;
    }

    try {
        return decodeURIComponent(match[1]);
    } catch {
        return null;
    }
}
