'use client';

import { useState } from 'react';
import { t } from '@/lib/i18n/he';

import { MarketingPager } from '@/components/marketing/marketing-pager';
import { cn } from '@/lib/utils';
import type {
    MarketingAudience,
    MarketingRecommendationItem,
} from '@/types/marketing';

const DEFAULT_PHOTO = '/images/marketing/figma/courier-yaakov.jpg';
const PAGE_SIZE = 2;

/** Figma המלצות (386:882 / 386:893 + offer portraits): used when payload has no quotes. */
const FIGMA_RECOMMENDATIONS: MarketingRecommendationItem[] = [
    {
        id: -1,
        name: 'דניאל כהן',
        type: 'בעלים',
        title: 'Urban Store · תל אביב',
        body: 'מאז שהתחלנו להשתמש במערכת, הרבה יותר קל לנו למצוא משלוחים במהירות. הכל פשוט, נוח וחוסך לנו המון זמן בהתנהלות היומיומית.',
        logo_url: '/images/marketing/figma/courier-yaakov.jpg',
    },
    {
        id: -2,
        name: 'נועה ביטון',
        type: 'בעלים',
        title: 'Cafe Line · חיפה',
        body: 'ההצעות מגיעות תוך דקות, והמחיר גלוי מראש. אנחנו בוחרים שליח בלי הפתעות.',
        logo_url: '/images/marketing/figma/courier-uri.jpg',
    },
    {
        id: -3,
        name: 'אורי מזרחי',
        type: 'מנהל תפעול',
        title: 'Fresh Box · ראשון לציון',
        body: 'בלי אחוזי תיווך. משלמים לשליח את מה שסיכמנו, והחשבון נשאר ברור.',
        logo_url: '/images/marketing/figma/courier-samar.jpg',
    },
    {
        id: -4,
        name: 'מיכל אברהם',
        type: 'בעלים',
        title: 'Bloom · הרצליה',
        body: 'פרסום אחד, כמה הצעות, ואנחנו בדרך. זה חוסך לנו שיחות ותיאומים.',
        logo_url: '/images/marketing/figma/courier-dana.jpg',
    },
];

/** Only the Figma שליח frame has this block; ללא בחירה and לקוח do not. */
export function shouldShowMarketingRecommendations(
    audience: MarketingAudience,
): boolean {
    return audience === 'courier';
}

export function recommendationsForBoard(
    recommendations: MarketingRecommendationItem[],
): MarketingRecommendationItem[] {
    return recommendations.length > 0
        ? recommendations.slice(0, 6)
        : FIGMA_RECOMMENDATIONS;
}

type MarketingRecommendationsProps = {
    audience: MarketingAudience;
    recommendations: MarketingRecommendationItem[];
    /** /esek shows the block regardless of audience. */
    alwaysShow?: boolean;
};

export function MarketingRecommendations({
    audience,
    recommendations,
    alwaysShow = false,
}: MarketingRecommendationsProps) {
    
    const [page, setPage] = useState(0);

    if (!alwaysShow && !shouldShowMarketingRecommendations(audience)) {
        return <section id="about" className="sr-only" aria-hidden="true" />;
    }

    const cards = recommendationsForBoard(recommendations);
    const pageCount = Math.ceil(cards.length / PAGE_SIZE);
    const safePage = page % pageCount;
    const visible = cards.slice(
        safePage * PAGE_SIZE,
        safePage * PAGE_SIZE + PAGE_SIZE,
    );

    return (
        <section id="about" className="px-4 pb-16 md:px-8 md:pb-24">
            {/* Figma Rectangle 73 sits inside the yellow courier slab (1px rim). */}
            <div className="mx-auto w-full max-w-[1438px] rounded-b-sabo-panel bg-sabo-yellow px-px pb-px">
                <div className="rounded-sabo-panel bg-sabo-dark px-5 pt-10 pb-6 sm:px-8 md:pt-14">
                    <h2 className="text-center font-marketing text-3xl leading-none font-extrabold text-sabo-yellow sm:text-5xl lg:text-[80px]">
                        {t('marketing.recommendations.heading')}
                    </h2>

                    <div
                        className={cn(
                            'mx-auto mt-10 grid w-full gap-6 md:mt-[43px] lg:gap-[55px] lg:pr-[41px]',
                            visible.length > 1
                                ? 'max-w-[1350px] lg:grid-cols-2'
                                : 'max-w-[668px]',
                        )}
                    >
                        {visible.map((item) => (
                            <article
                                key={item.id}
                                className="relative min-h-[232px] rounded-[30px] bg-white pt-[42px] pr-[132px] pb-6 pl-[25px] text-right text-sabo-dark lg:pr-[193px]"
                            >
                                <img
                                    src={item.logo_url || DEFAULT_PHOTO}
                                    alt=""
                                    className="absolute top-[30px] right-4 size-[104px] rounded-full object-cover lg:-right-[41px] lg:size-[168px]"
                                />
                                <img
                                    src="/images/marketing/recommendation-quote.svg"
                                    alt=""
                                    width={64}
                                    height={64}
                                    className="absolute top-[26px] left-[25px] size-12 rotate-180 lg:size-16"
                                />
                                <p className="text-[22px] leading-[1.164] font-bold">
                                    {item.name}
                                </p>
                                <p className="mt-[5px] text-lg leading-[1.164] font-normal lg:text-xl">
                                    {item.type}
                                    {item.title ? `, ${item.title}` : ''}
                                </p>
                                <p className="mt-8 max-w-[356px] text-base leading-[116.4%] font-light lg:text-lg">
                                    {item.body}
                                </p>
                            </article>
                        ))}
                    </div>

                    <MarketingPager
                        className="mt-[43px]"
                        count={pageCount}
                        activeIndex={safePage}
                        onSelect={setPage}
                    />
                </div>
            </div>
        </section>
    );
}
