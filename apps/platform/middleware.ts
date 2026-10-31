import { NextResponse } from "next/server";
import type { NextRequest } from "next/server";
import { markdownSlug } from "@/lib/content/markdown-path";

// Keep in sync with SABO_SESSION_COOKIE in lib/auth-api.ts (not imported to keep the edge bundle lean).
const SABO_SESSION_COOKIE = "sabo_session";

/**
 * Rewrites `/{slug}.md` to the markdown route handler, and guards auth routes by session cookie:
 * `/dashboard` needs one, `/login` and `/register/*` skip when already logged in.
 * The cookie is only a hint: the dashboard still validates it and clears a stale one.
 */
export function middleware(request: NextRequest) {
    const { pathname } = request.nextUrl;
    const hasSession = Boolean(request.cookies.get(SABO_SESSION_COOKIE)?.value);

    if (pathname === "/dashboard" && !hasSession && !request.nextUrl.searchParams.has("impersonate_token")) {
        return NextResponse.redirect(new URL("/login", request.url));
    }

    if ((pathname === "/login" || pathname.startsWith("/register/")) && hasSession) {
        return NextResponse.redirect(new URL("/dashboard", request.url));
    }

    const slug = markdownSlug(pathname);

    if (slug === null) {
        return NextResponse.next();
    }

    const url = request.nextUrl.clone();
    url.pathname = `/content-markdown/${encodeURIComponent(slug)}`;

    return NextResponse.rewrite(url);
}

export const config = {
    matcher: ["/dashboard", "/login", "/register/:path*", "/:file([^/]+\\.md)"],
};
