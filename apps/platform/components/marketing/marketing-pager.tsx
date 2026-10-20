import { t } from '@/lib/i18n/he';

import { cn } from '@/lib/utils';

type MarketingPagerProps = {
    count: number;
    activeIndex: number;
    onSelect: (index: number) => void;
    orientation?: 'horizontal' | 'vertical';
    tone?: 'light' | 'dark';
    className?: string;
};

/**
 * Horizontal (Figma Group 73/77): active page is a 289×13 bar, the rest are 18px dots.
 * Vertical (Figma Rectangle 58 + Ellipses): active page is a 10×229 bar, the rest are 13px dots.
 */
export function MarketingPager({
    count,
    activeIndex,
    onSelect,
    orientation = 'horizontal',
    tone = 'light',
    className,
}: MarketingPagerProps) {
    
    const vertical = orientation === 'vertical';

    if (count <= 1) {
        return null;
    }

    return (
        <div
            dir="ltr"
            className={cn(
                'flex items-center justify-center',
                vertical ? 'flex-col gap-[min(30px,2vw)]' : 'gap-[18px]',
                className,
            )}
        >
            {Array.from({ length: count }, (_, index) => {
                const active = index === activeIndex;

                return (
                    <button
                        key={index}
                        type="button"
                        aria-label={t("marketing.pager.goTo", {
                            page: index + 1,
                        })}
                        aria-current={active ? 'true' : undefined}
                        onClick={() => onSelect(index)}
                        className={cn(
                            // Wider hit area than the 10–13px mark itself.
                            "relative shrink-0 rounded-full transition-all duration-300 after:absolute after:-inset-2 after:content-['']",
                            tone === 'dark' ? 'bg-sabo-dark' : 'bg-white',
                            vertical
                                ? active
                                    ? 'h-[min(229px,15.15vw)] w-[10px]'
                                    : 'size-[13px] hover:opacity-80'
                                : active
                                  ? 'mx-[23px] h-[13px] w-[min(289px,36vw)]'
                                  : 'size-[18px] hover:opacity-80',
                        )}
                    />
                );
            })}
        </div>
    );
}
