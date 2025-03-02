// import { clerkMiddleware, createRouteMatcher } from '@clerk/nextjs/server'
import createMiddleware from 'next-intl/middleware'
import { betterFetch } from "@better-fetch/fetch";
import { NextRequest, NextResponse } from "next/server";
import { auth } from '@repo/utils';
import { AppConfig } from './utils/app-config'

const publicPages = ['/', '/auth', '/blog'];

const intlMiddleware = createMiddleware({
    locales: AppConfig.locales,
    defaultLocale: AppConfig.defaultLocale,
});

type Session = typeof auth.$Infer.Session;

export async function middleware(request: NextRequest) {
    if (!publicPages.includes(request.nextUrl.pathname)) {
        const { data: session } = await betterFetch<Session>("/api/auth/get-session", {
            baseURL: request.nextUrl.origin,
            headers: {
                cookie: request.headers.get("cookie") || "", // Forward the cookies from the request
            },
        });

        if (!session) {
            return NextResponse.redirect(new URL("/auth/en/sign-in", request.url));
        }
    }

    return intlMiddleware(request);;
}
export const config = {
    matcher: [
        // Skip Next.js internals and all static files, unless found in search params
        '/((?!_next|[^?]*\\.(?:html?|css|js(?!on)|jpe?g|webp|png|gif|svg|ttf|woff2?|ico|csv|docx?|xlsx?|zip|webmanifest)).*)',
        // Always run for API routes
        '/(api|trpc)(.*)',
    ],
}