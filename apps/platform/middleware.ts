import { NextResponse } from "next/server";
import type { NextRequest } from "next/server";

/** Rewrites a CMS slug to an internal page. `/` stays fixed. */
const slugs: Record<string, string> = {
    "/esek": "/esek",
    "/shaliach": "/shaliach",
};

export function middleware(request: NextRequest) {
    const target = slugs[request.nextUrl.pathname];
    if (!target) {
        return NextResponse.next();
    }
    return NextResponse.next();
}
