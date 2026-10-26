import { NextResponse } from "next/server";
import type { NextRequest } from "next/server";
import { markdownSlug } from "@/lib/content/markdown-path";

/** Rewrites `/{slug}.md` to the markdown route handler. Everything else passes through. */
export function middleware(request: NextRequest) {
    const slug = markdownSlug(request.nextUrl.pathname);

    if (slug === null) {
        return NextResponse.next();
    }

    const url = request.nextUrl.clone();
    url.pathname = `/content-markdown/${encodeURIComponent(slug)}`;

    return NextResponse.rewrite(url);
}

export const config = {
    matcher: "/:file([^/]+\\.md)",
};
