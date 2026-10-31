'use client';

import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { motion, useReducedMotion } from 'motion/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { logoutAndLeave, useSessionUser } from '@/lib/auth-api';
import { t } from '@/lib/i18n/he';

import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import type { MarketingHomeRoutes } from '@/types/marketing';

type MarketingHeaderProps = {
    routes: MarketingHomeRoutes;
    /** The courier landing page shows only the login pill (Figma 220:118). */
    showAudienceLinks?: boolean;
};

const FOCUS =
    'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow';

const SECTION_LINKS = [
    ['/#top', 'marketing.nav.home'],
    ['/#about', 'marketing.nav.about'],
    ['/#how', 'marketing.nav.how'],
    ['/#prices', 'marketing.nav.prices'],
    ['/#faq', 'marketing.nav.faq'],
] as const;

export function MarketingHeader({
    routes,
    showAudienceLinks = true,
}: MarketingHeaderProps) {
    const reduceMotion = useReducedMotion();
    const router = useRouter();
    const { session } = useSessionUser();
    const loggedIn = Boolean(session);
    const [expanded, setExpanded] = useState(false);
    const duration = reduceMotion ? 0 : 0.16;

    return (
        <header className="pointer-events-none absolute inset-x-0 top-4 z-40 mx-auto w-[min(1415px,calc(100%-1.5rem))]">
            <div className="pointer-events-auto flex items-center justify-between gap-2 rounded-full bg-white px-3 py-2.5 shadow-sabo-card sm:px-5 md:px-6">
                <Link
                    href={routes.home}
                    className={cn('flex shrink-0 items-center rounded-full', FOCUS)}
                    aria-label={t('marketing.nav.home')}
                >
                    <img
                        src="/images/marketing/logo-mark.png"
                        alt=""
                        className="h-9 w-auto sm:h-11"
                    />
                </Link>

                <nav className="hidden items-center gap-5 text-[15px] text-sabo-black lg:flex xl:gap-7 xl:text-xl xl:font-light">
                    {SECTION_LINKS.map(([href, key]) => (
                        <Link key={href} href={href} className={cn('rounded-sm', FOCUS)}>
                            {t(key)}
                        </Link>
                    ))}
                </nav>

                <DropdownMenu>
                    <DropdownMenuTrigger
                        className={cn(
                            'inline-flex size-10 items-center justify-center rounded-full bg-sabo-yellow text-sabo-black lg:hidden',
                            FOCUS,
                        )}
                        aria-label={t('marketing.header.menu')}
                    >
                        <MenuIcon />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        className="min-w-52 text-end"
                    >
                        {SECTION_LINKS.map(([href, key]) => (
                            <DropdownMenuItem key={href} href={href}>
                                {t(key)}
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuContent>
                </DropdownMenu>

                <div
                    className="relative flex min-w-0 items-center"
                    onMouseEnter={() => setExpanded(true)}
                    onMouseLeave={() => setExpanded(false)}
                    onFocus={() => setExpanded(true)}
                    onBlur={(event) => {
                        if (
                            !event.currentTarget.contains(event.relatedTarget)
                        ) {
                            setExpanded(false);
                        }
                    }}
                >
                    <div className="flex overflow-hidden rounded-full text-sm font-medium sm:text-base">
                        <Link
                            href={loggedIn ? '/dashboard' : routes.login}
                            className={cn(
                                'shrink-0 bg-sabo-yellow px-5 py-2.5 text-center text-sabo-black sm:px-8 sm:py-3',
                                FOCUS,
                            )}
                        >
                            {loggedIn ? t('marketing.header.account') : t('marketing.header.login')}
                        </Link>
                        {loggedIn ? (
                            <button
                                type="button"
                                onClick={() => void logoutAndLeave(router, '/')}
                                className={cn(
                                    'shrink-0 bg-sabo-red px-4 py-2.5 text-center text-white sm:px-6 sm:py-3',
                                    FOCUS,
                                )}
                            >
                                {t('marketing.header.logout')}
                            </button>
                        ) : null}
                        {showAudienceLinks && !loggedIn ? (
                            <motion.div
                                initial={false}
                                animate={{
                                    opacity: expanded ? 1 : 0,
                                    maxWidth: expanded ? 420 : 0,
                                }}
                                transition={{ duration, ease: 'easeOut' }}
                                className="flex overflow-hidden"
                            >
                                <Link
                                    href={routes.couriers}
                                    className={cn(
                                        'shrink-0 bg-sabo-red px-3 py-2.5 text-center text-white sm:px-5 md:px-8 md:py-3',
                                        FOCUS,
                                    )}
                                >
                                    {t('marketing.header.iAmCourier')}
                                </Link>
                                <Link
                                    href={routes.advertisers}
                                    className={cn(
                                        'shrink-0 bg-sabo-black px-3 py-2.5 text-center text-white sm:px-5 md:px-8 md:py-3',
                                        FOCUS,
                                    )}
                                >
                                    {t('marketing.header.postAd')}
                                </Link>
                            </motion.div>
                        ) : null}
                    </div>
                </div>
            </div>
        </header>
    );
}

function MenuIcon() {
    return (
        <svg aria-hidden viewBox="0 0 24 24" className="size-5 fill-current">
            <path d="M4 7h16v2H4V7Zm0 4h16v2H4v-2Zm0 4h16v2H4v-2Z" />
        </svg>
    );
}

export function MarketingPillLink({
    href,
    children,
    className,
}: {
    href: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'inline-flex items-center justify-center rounded-full bg-sabo-yellow px-8 py-4 text-center text-lg font-medium text-sabo-black transition-colors hover:bg-sabo-black hover:text-white md:text-xl',
                FOCUS,
                className,
            )}
        >
            {children}
        </Link>
    );
}
