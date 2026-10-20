/** Validates on-demand revalidation requests (Bearer or x-revalidate-token). */
export function isRevalidateAuthorized(
    authorization: string | null,
    revalidateToken: string | null,
    secret: string | undefined,
): boolean {
    if (!secret || secret.length === 0) {
        return false;
    }

    if (revalidateToken === secret) {
        return true;
    }

    if (!authorization?.startsWith("Bearer ")) {
        return false;
    }

    const token = authorization.slice("Bearer ".length).trim();

    return token.length > 0 && token === secret;
}
