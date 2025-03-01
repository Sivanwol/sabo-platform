import { clerkMiddleware, createRouteMatcher } from '@clerk/nextjs/server'
import createMiddleware from 'next-intl/middleware'

import { AppConfig } from './utils/app-config'

const publicPages = ['/', '/auth'];

const intlMiddleware = createMiddleware({
    locales: AppConfig.locales,
    defaultLocale: AppConfig.defaultLocale,
});

// const isProtectedRoute = createRouteMatcher(['dashboard/(.*)'])
const isPublicRoute = createRouteMatcher(publicPages)
const isTenantRoute = createRouteMatcher(['/business/(.*)'])
const isBackofficeRoute = createRouteMatcher(['/backoffice/(.*)'])

export default clerkMiddleware(async (auth, req) => {
    // For protected routes, apply appropriate authorization checks
    if (!isPublicRoute(req)) {
        if (isTenantRoute(req)) {
            await auth.protect((has) => has({ permission: 'org:business:access' }));
        } else if (isBackofficeRoute(req)) {
            await auth.protect((has) => has({ permission: 'org:backoffice:access' }));
        } else {
            await auth.protect();
        }
    }
    
    // Apply internationalization middleware
    return intlMiddleware(req);
}, { 
    debug: process.env.NODE_ENV === 'development' 
});

export const config = {
    matcher: [
        // Skip Next.js internals and all static files, unless found in search params
        '/((?!_next|[^?]*\\.(?:html?|css|js(?!on)|jpe?g|webp|png|gif|svg|ttf|woff2?|ico|csv|docx?|xlsx?|zip|webmanifest)).*)',
        // Always run for API routes
        '/(api|trpc)(.*)',
    ],
}