import Link from 'next/link';
import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';
import type {
    MarketingAudience,
    MarketingAudienceChangeHandler,
    MarketingHomeRoutes,
} from '@/types/marketing';

type MarketingAudienceChoiceProps = {
    audience: MarketingAudience;
    onAudienceChange: MarketingAudienceChangeHandler;
    routes: MarketingHomeRoutes;
};

export function MarketingAudienceChoice({
    audience,
    onAudienceChange,
    routes,
}: MarketingAudienceChoiceProps) {
    

    return (
        <section className="bg-white px-4 py-16 md:px-8 md:py-20">
            <div className="relative mx-auto flex w-full max-w-[1008px] flex-col items-center text-center">
                <div className="relative inline-block max-w-full">
                    <img
                        src="/images/marketing/audience-choice-mark.svg"
                        alt=""
                        width={257}
                        height={171}
                        className="pointer-events-none absolute top-[39px] right-full z-0 hidden scale-x-[-1] lg:block"
                    />
                    <img
                        src="/images/marketing/audience-choice-mark.svg"
                        alt=""
                        width={257}
                        height={171}
                        className="pointer-events-none absolute top-[42px] left-full z-0 hidden lg:block"
                    />
                    <h2 className="relative z-[1] bg-white px-1 font-marketing text-4xl leading-none font-extrabold text-sabo-dark sm:text-5xl lg:text-[80px]">
                        {t('marketing.audienceChoice.heading')}
                    </h2>
                </div>

                <div className="relative z-10 mt-10 flex w-full flex-col items-center gap-6 lg:mt-[68px] lg:flex-row lg:justify-center lg:gap-[52px]">
                    <ChoiceButton
                        tone="yellow"
                        active={audience === 'customer'}
                        href={routes.registerBusiness}
                        onSelect={(source) =>
                            onAudienceChange('customer', source)
                        }
                    >
                        {t('marketing.cta.wantToShip')}
                    </ChoiceButton>
                    <span className="shrink-0 font-marketing text-4xl leading-none font-extrabold text-sabo-dark lg:text-[56px]">
                        {t('marketing.cta.or')}
                    </span>
                    <ChoiceButton
                        tone="dark"
                        active={audience === 'courier'}
                        href={routes.couriers}
                        onSelect={(source) => onAudienceChange('courier', source)}
                    >
                        {t('marketing.cta.wantToDeliver')}
                    </ChoiceButton>
                </div>
            </div>
        </section>
    );
}

function ChoiceButton({
    tone,
    active,
    href,
    onSelect,
    children,
}: {
    tone: 'yellow' | 'dark';
    active: boolean;
    href: string;
    onSelect: (source: HTMLElement) => void;
    children: string;
}) {
    return (
        <Link
            href={href}
            data-audience-scroll-anchor=""
            onClick={(event) => onSelect(event.currentTarget)}
            aria-current={active ? 'true' : undefined}
            className={cn(
                'flex h-[88px] w-full max-w-[423.5px] items-center justify-center rounded-full px-8 text-center text-2xl leading-none font-medium whitespace-nowrap transition-colors sm:h-[104px] sm:text-[32px] lg:h-[121px] lg:w-auto lg:flex-1 lg:text-[39px]',
                tone === 'yellow'
                    ? 'bg-sabo-yellow text-black hover:bg-sabo-black hover:text-white'
                    : 'bg-sabo-dark text-white hover:bg-sabo-red',
            )}
        >
            {children}
        </Link>
    );
}
