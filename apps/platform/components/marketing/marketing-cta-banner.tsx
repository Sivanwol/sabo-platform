import Link from 'next/link';
import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';
import type { MarketingHomeRoutes } from '@/types/marketing';

type MarketingCtaBannerProps = {
    routes: MarketingHomeRoutes;
    variant?: 'home' | 'courier' | 'advertiser';
};

/**
 * Mid-page white CTA. Figma Vectors 13/14 (nodes 336:2047 / 336:2048):
 * open rounded corner brackets — stroke black, width 2, dasharray 20 20,
 * linecap round, corner radius 25. SVG strokes, not a native dashed border.
 */
export function MarketingCtaBanner({
    routes,
    variant = 'home',
}: MarketingCtaBannerProps) {
    
    // Figma 418:480: courier banner pairs sign-up (yellow) with browsing open jobs (dark).
    // The advertiser banner pairs publishing (yellow) with advertiser sign-up (dark).
    const copy =
        variant === 'advertiser'
            ? {
                  heading: t('marketing.advertiserCtaBanner.heading'),
                  subheading: t('marketing.advertiserCtaBanner.subheading'),
                  yellow: {
                      href: routes.registerBusiness,
                      label: t('marketing.advertiserCtaBanner.publish'),
                  },
                  dark: {
                      href: routes.registerBusiness,
                      label: t('marketing.advertiserCtaBanner.register'),
                  },
              }
            : variant === 'courier'
            ? {
                  heading: t('marketing.courierCtaBanner.heading'),
                  subheading: t('marketing.courierCtaBanner.subheading'),
                  yellow: {
                      href: routes.registerCourier,
                      label: t('marketing.courierCtaBanner.register'),
                  },
                  dark: {
                      href: routes.board,
                      label: t('marketing.courierCtaBanner.browse'),
                  },
              }
            : {
                  heading: t('marketing.ctaBanner.heading'),
                  subheading: t('marketing.ctaBanner.subheading'),
                  yellow: {
                      href: routes.registerBusiness,
                      label: t('marketing.ctaBanner.publishShipment'),
                  },
                  dark: {
                      href: routes.registerCourier,
                      label: t('marketing.ctaBanner.registerCourier'),
                  },
              };

    return (
        <section
            className="bg-white px-4 py-16 md:px-8 md:py-24"
            aria-label={copy.heading.replace('\n', ' ')}
        >
            <div className="mx-auto flex w-full max-w-[1008px] flex-col items-center text-center">
                <h2 className="font-marketing text-[clamp(2.25rem,6vw,5rem)] leading-none font-extrabold whitespace-pre-line text-sabo-dark">
                    {copy.heading}
                </h2>

                <div className="relative mt-10 w-full sm:mt-12">
                    <img
                        src="/images/marketing/cta-dash-left.svg"
                        alt=""
                        width={149}
                        height={171}
                        className="pointer-events-none absolute top-0 left-0 z-0 hidden sm:block"
                    />
                    <img
                        src="/images/marketing/cta-dash-right.svg"
                        alt=""
                        width={134}
                        height={171}
                        className="pointer-events-none absolute top-0 right-0 z-0 hidden sm:block"
                    />

                    <p className="absolute top-0 left-1/2 z-10 max-w-[calc(100%-2rem)] -translate-x-1/2 -translate-y-1/2 bg-white px-3 text-base text-sabo-dark sm:px-4 sm:text-lg md:text-[28px] md:leading-tight">
                        {copy.subheading}
                    </p>

                    <div className="relative z-10 flex w-full flex-col items-center gap-4 px-5 pt-14 pb-10 sm:px-10 sm:pt-16 sm:pb-12 md:gap-8 md:px-14 md:pt-[99px] md:pb-14">
                        <div className="flex w-full flex-col items-center gap-4 sm:flex-row sm:justify-center sm:gap-5 md:gap-[52px]">
                            <CtaPill href={copy.yellow.href} tone="yellow">
                                {copy.yellow.label}
                            </CtaPill>
                            <span className="shrink-0 font-marketing text-2xl leading-none font-extrabold text-sabo-dark md:text-[32px]">
                                {t('marketing.cta.or')}
                            </span>
                            <CtaPill href={copy.dark.href} tone="dark">
                                {copy.dark.label}
                            </CtaPill>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

function CtaPill({
    href,
    tone,
    children,
}: {
    href: string;
    tone: 'yellow' | 'dark';
    children: string;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'inline-flex min-h-[56px] min-w-[200px] items-center justify-center rounded-full px-8 py-4 text-center text-lg font-medium transition-colors md:min-h-[64px] md:min-w-[240px] md:text-xl',
                tone === 'yellow'
                    ? 'bg-sabo-yellow text-sabo-black hover:bg-sabo-black hover:text-white'
                    : 'bg-sabo-dark text-white hover:bg-sabo-black',
            )}
        >
            {children}
        </Link>
    );
}
