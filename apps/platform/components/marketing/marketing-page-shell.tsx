'use client';

import Link from 'next/link';
import type { PropsWithChildren } from 'react';
import { useEffect, useState } from 'react';
import { t } from '@/lib/i18n/he';

import { AccessibilityToolbar } from '@/components/marketing/accessibility-toolbar';
import { Button } from '@/components/ui/button';
import { readConsent, writeConsent } from '@/lib/board-cookies';

type MarketingPageShellProps = PropsWithChildren<{
    title: string;
    cookiesHref: string;
}>;

/** Shared frame for the guest marketing pages: head title, smooth scroll, cookie banner. */
export function MarketingPageShell({
    cookiesHref,
    children,
}: MarketingPageShellProps) {
    // Consent lives in document.cookie — only read after mount so SSR and the
    // first client paint match (banner off), then reveal if still needed.
    const [showBanner, setShowBanner] = useState(false);

    useEffect(() => {
        setShowBanner(!readConsent());
    }, []);

    return (
        <div
            className="min-h-svh bg-sabo-surface font-marketing text-sabo-black"
            dir="rtl"
        >
            <a
                href="#content"
                className="bg-sabo-yellow text-sabo-black focus:outline-sabo-yellow absolute start-4 top-4 z-[100] -translate-y-[200%] rounded-full px-4 py-2 text-sm font-semibold shadow-sabo-card focus:translate-y-0 focus:outline-2 focus:outline-offset-2"
            >
                {t('marketing.skipToContent')}
            </a>

            <main id="content" tabIndex={-1} className="outline-none">
                {children}
            </main>

            <AccessibilityToolbar />

            {showBanner ? (
                <section
                    className="fixed bottom-4 left-1/2 z-50 w-[min(calc(100vw-2rem),56rem)] -translate-x-1/2 rounded-lg border bg-white p-4 shadow-2xl"
                    aria-label={t('welcome.cookies.title')}
                >
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1 text-end text-sm leading-6">
                            <p className="font-semibold">
                                {t('welcome.cookies.title')}
                            </p>
                            <p className="text-sabo-gray">
                                {t('welcome.cookies.body')}{' '}
                                <Link
                                    href={cookiesHref}
                                    className="font-medium text-sabo-black underline-offset-4 hover:underline"
                                >
                                    {t('welcome.cookies.termsLink')}
                                </Link>
                            </p>
                        </div>
                        <Button
                            type="button"
                            className="rounded-full bg-sabo-yellow text-sabo-black hover:bg-sabo-black hover:text-white"
                            onClick={() => {
                                writeConsent();
                                setShowBanner(false);
                            }}
                        >
                            {t('welcome.cookies.accept')}
                        </Button>
                    </div>
                </section>
            ) : null}
        </div>
    );
}
