"use client";

import { motion, useReducedMotion } from "motion/react";
import Link from "next/link";

import type { MarketingHowItWorksAd } from "@/types/marketing";

export type MarketingOfferCardLabels = {
    offerLabel: string;
    takeLabel: string;
    sendOfferLabel: string;
};

type MarketingOfferCardProps = {
    ad: MarketingHowItWorksAd;
    labels: MarketingOfferCardLabels;
    registerHref: string;
    isOffering: boolean;
    onOffer: () => void;
    onInteract?: () => void;
};

const forwardSpring = { type: "spring" as const, stiffness: 500, damping: 14 };
const badgeSpring = { type: "spring" as const, stiffness: 420, damping: 32 };
const reverseEase = { duration: 0.18, ease: "easeIn" as const };
const labelFade = { duration: 0.15, ease: "easeOut" as const };

export function MarketingOfferCard({
    ad,
    labels,
    registerHref,
    isOffering,
    onOffer,
    onInteract,
}: MarketingOfferCardProps) {
    const reduceMotion = useReducedMotion();
    const instant = reduceMotion ? { duration: 0 } : undefined;
    const fillTransition = isOffering
        ? (instant ?? { duration: 0.22, ease: "easeOut" as const })
        : (instant ?? reverseEase);
    const priceTransition = isOffering
        ? (instant ?? { ...forwardSpring, delay: 0.12 })
        : (instant ?? reverseEase);
    const labelTransition = instant ?? labelFade;

    return (
        <article
            data-offering={isOffering ? "true" : undefined}
            className="relative w-full max-w-[330px] rounded-[24px] bg-[#f8f8f8] px-[14px] pt-2.5 pb-3.5"
            onClick={(event) => event.stopPropagation()}
            onPointerDown={onInteract}
            onFocusCapture={onInteract}
        >
            <div className="relative min-h-[110px] ps-[92px] pt-1">
                <motion.div
                    className={`absolute top-0 start-0 flex size-[85px] flex-col items-center justify-center text-center leading-none font-medium ${
                        ad.is_urgent
                            ? "bg-[#ee2418] text-white"
                            : "bg-[#dfdfdf] text-black"
                    }`}
                    initial={false}
                    animate={{
                        borderRadius: isOffering ? 28 : 42.5,
                    }}
                    transition={reduceMotion ? { duration: 0 } : badgeSpring}
                >
                    <span
                        className={
                            ad.is_urgent || ad.when_date.length <= 3
                                ? "text-[20px]"
                                : "text-[16px]"
                        }
                    >
                        {ad.when_date}
                    </span>
                    <span className="mt-0.5 text-[20px]">{ad.when_time}</span>
                </motion.div>

                <div className="text-center">
                    <p className="truncate text-[21px] leading-none font-bold text-[#152217]">
                        {ad.title}
                    </p>
                    <div className="mt-2 flex items-center justify-center gap-1.5 text-[17px] leading-none font-light text-black">
                        {ad.route_note ? (
                            <span className="truncate">{ad.route_note}</span>
                        ) : (
                            <>
                                <span className="truncate">{ad.pickup}</span>
                                <img
                                    src="/images/marketing/how/route.svg"
                                    alt=""
                                    width={39}
                                    height={4}
                                    className="h-[4px] w-[39px] shrink-0 rotate-180"
                                />
                                <span className="truncate">{ad.dropoff}</span>
                            </>
                        )}
                    </div>
                    <p className="mt-2.5 leading-none font-bold text-[#152217]">
                        <span className="text-[21px]">₪</span>
                        <span className="text-[29px]">{ad.price_ils}</span>
                    </p>
                </div>
            </div>

            {/* LTR keeps the yellow control on the left in both states (Figma offering). */}
            <div
                dir="ltr"
                className="relative mt-3 flex h-[51px] items-center justify-center rounded-full bg-[#152217] px-[10px]"
            >
                <div className="relative flex h-[35px] w-full max-w-[281px] items-center justify-between gap-2">
                    <motion.div
                        aria-hidden
                        className="pointer-events-none absolute inset-0 origin-left rounded-full bg-[#f3f4f5]"
                        initial={false}
                        animate={{
                            scaleX: isOffering ? 1 : 0,
                            opacity: isOffering ? 1 : 0,
                        }}
                        transition={fillTransition}
                    />

                    <Link
                        href={registerHref}
                        className="relative z-10 flex h-[35px] w-[137px] shrink-0 items-center justify-center rounded-full bg-[#ffc800] px-2 text-[12.7px] font-medium whitespace-nowrap text-[#152217]"
                    >
                        <span className="relative inline-grid place-items-center">
                            <motion.span
                                className="col-start-1 row-start-1"
                                initial={false}
                                animate={{
                                    opacity: isOffering ? 0 : 1,
                                    filter: isOffering
                                        ? "blur(2px)"
                                        : "blur(0px)",
                                }}
                                transition={labelTransition}
                            >
                                {labels.takeLabel}
                            </motion.span>
                            <motion.span
                                className="col-start-1 row-start-1"
                                initial={false}
                                animate={{
                                    opacity: isOffering ? 1 : 0,
                                    filter: isOffering
                                        ? "blur(0px)"
                                        : "blur(2px)",
                                }}
                                transition={labelTransition}
                            >
                                {labels.sendOfferLabel}
                            </motion.span>
                        </span>
                    </Link>

                    <div className="relative z-10 flex h-[35px] w-[137px] shrink-0 items-center justify-center">
                        <motion.div
                            className="absolute inset-0 rounded-full bg-[#f3f4f5]"
                            initial={false}
                            animate={{ opacity: isOffering ? 0 : 1 }}
                            transition={fillTransition}
                        />
                        <motion.span
                            aria-hidden={isOffering}
                            className="pointer-events-none relative z-10 text-[12.7px] font-medium text-[#152217]"
                            initial={false}
                            animate={{
                                opacity: isOffering ? 0 : 1,
                                filter: isOffering
                                    ? "blur(2px)"
                                    : "blur(0px)",
                            }}
                            transition={labelTransition}
                        >
                            {labels.offerLabel}
                        </motion.span>
                        {!isOffering ? (
                            <button
                                type="button"
                                onClick={onOffer}
                                className="absolute inset-0 z-20 rounded-full"
                                aria-label={labels.offerLabel}
                            />
                        ) : null}
                        <motion.span
                            aria-hidden={!isOffering}
                            className="pointer-events-none absolute inset-0 z-10 flex items-center justify-center text-[20px] leading-none font-medium text-[#152217]"
                            initial={false}
                            animate={
                                isOffering
                                    ? { opacity: 1, y: 0 }
                                    : { opacity: 0, y: -24 }
                            }
                            transition={priceTransition}
                        >
                            <span className="text-[15px]">₪</span>
                            {ad.price_ils}
                        </motion.span>
                    </div>
                </div>
            </div>
        </article>
    );
}
