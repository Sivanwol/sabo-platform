import Link from 'next/link';
import type { MouseEvent, ReactNode } from 'react';
import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';
import type {
    MarketingAudience,
    MarketingAudienceChangeHandler,
    MarketingHomeRoutes,
} from '@/types/marketing';

type MarketingHeroProps = {
    audience: MarketingAudience;
    onAudienceChange: MarketingAudienceChangeHandler;
    routes: MarketingHomeRoutes;
};

export function MarketingHero({
    audience,
    onAudienceChange,
    routes,
}: MarketingHeroProps) {
    

    return (
        <section
            id="top"
            className="relative isolate overflow-hidden bg-white px-4 pt-28 pb-16 text-sabo-black md:px-8 md:pt-36 md:pb-24"
        >
            <img
                src="/images/marketing/hero-bg.png"
                alt=""
                className="pointer-events-none absolute inset-0 -z-10 h-full w-full object-cover object-center"
            />
            <div className="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-b from-white/25 via-transparent to-white/55" />

            <div className="mx-auto flex w-full max-w-[1512px] flex-col items-center text-center">
                <h1 className="max-w-4xl font-marketing text-4xl leading-none font-bold text-sabo-black sm:text-5xl md:text-6xl lg:text-[95px]">
                    {t('marketing.hero.title')}
                </h1>
                <p className="mt-4 font-marketing text-2xl font-normal text-sabo-black sm:text-3xl md:mt-6 md:text-4xl lg:text-[54px]">
                    {t('marketing.hero.subtitle')}
                </p>
                <p className="mt-3 max-w-xl text-base leading-[120.5%] font-light text-sabo-black/80 md:text-lg lg:text-xl">
                    {t('marketing.hero.body')}
                </p>

                <div className="mt-8 flex w-full max-w-md flex-col gap-3 sm:max-w-none sm:flex-row sm:items-center sm:justify-center">
                    <AudienceButton
                        tone="yellow"
                        active={audience === 'customer'}
                        onClick={(event) =>
                            onAudienceChange(
                                audience === 'customer' ? 'none' : 'customer',
                                event.currentTarget,
                            )
                        }
                    >
                        {t('marketing.hero.iAmCustomer')}
                    </AudienceButton>
                    <AudienceButton
                        tone="green"
                        active={audience === 'courier'}
                        href={routes.couriers}
                    >
                        {t('marketing.hero.iAmCourier')}
                    </AudienceButton>
                </div>

                <p className="mt-8 text-sm text-sabo-gray md:text-base">
                    {t('marketing.hero.badge')}
                </p>
            </div>
        </section>
    );
}

function AudienceButton({
    tone,
    active,
    onClick,
    href,
    children,
}: {
    tone: 'yellow' | 'green';
    active: boolean;
    onClick?: (event: MouseEvent<HTMLButtonElement>) => void;
    href?: string;
    children: ReactNode;
}) {
    const className = cn(
        'min-w-[217px] rounded-full px-8 py-4 text-center text-lg font-medium transition-colors md:text-xl',
        tone === 'green'
            ? 'bg-sabo-green-deep text-white hover:bg-sabo-dark'
            : 'bg-sabo-yellow text-sabo-dark hover:bg-sabo-black hover:text-white',
        active && 'ring-2 ring-sabo-green-deep ring-offset-2',
    );

    if (href) {
        return (
            <Link href={href} className={className}>
                {children}
            </Link>
        );
    }

    return (
        <button
            type="button"
            data-audience-scroll-anchor=""
            onClick={onClick}
            aria-pressed={active}
            className={className}
        >
            {children}
        </button>
    );
}
