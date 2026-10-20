export const COOKIE_CONSENT = "sabo_cookie_consent";
export const COOKIE_MAX_AGE_SECONDS = 60 * 60 * 24 * 365;

export function readCookie(name: string): string | null {
    if (typeof document === "undefined") {
        return null;
    }

    const prefix = `${name}=`;

    for (const segment of document.cookie.split(";")) {
        const trimmed = segment.trim();

        if (trimmed.startsWith(prefix)) {
            return decodeURIComponent(trimmed.slice(prefix.length));
        }
    }

    return null;
}

export function writeCookie(name: string, value: string, maxAge: number): void {
    if (typeof document === "undefined") {
        return;
    }

    document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=${maxAge}; SameSite=Lax`;
}

export function readConsent(): boolean {
    return readCookie(COOKIE_CONSENT) === "accepted";
}

export function writeConsent(): void {
    writeCookie(COOKIE_CONSENT, "accepted", COOKIE_MAX_AGE_SECONDS);
}
