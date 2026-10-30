"use client";

import { useState } from "react";
import { t } from "@/lib/i18n/he";

import { CourierProfileDialog } from "@/components/marketing/courier-profile-dialog";
import {
    MarketingHowItWorksDialog,
    type AdvertiserHowItWorks,
} from "@/components/marketing/marketing-how-it-works-dialog";
import { MarketingPillLink } from "@/components/marketing/marketing-header";
import { howItWorksStepKeyAt } from "@/lib/how-it-works-steps";
import type { MarketingAdvertiserCourier } from "@/lib/load-marketing";
import type {
    MarketingAudience,
    MarketingHowItWorks,
    MarketingHowItWorksStepKey,
    MarketingHomeRoutes,
} from "@/types/marketing";

const STEP_MARKS = [
    {
        rest: "/images/marketing/how-num-01.svg",
        hover: "/images/marketing/how-num-01-yellow.svg",
    },
    {
        rest: "/images/marketing/how-num-02.svg",
        hover: "/images/marketing/how-num-02-yellow.svg",
    },
    {
        rest: "/images/marketing/how-num-03.svg",
        hover: "/images/marketing/how-num-03-yellow.svg",
    },
] as const;

const NUMBER_TRANSFORM =
    "pointer-events-none absolute bottom-0 left-1/2 z-[1] h-[40%] w-auto max-w-none origin-bottom -translate-x-1/2 translate-y-[5%] -skew-x-[10deg] select-none transition-opacity duration-200";

// Figma Group 23: lower at trailing digit edge, slight intrusion (~8%), above the number.
const HOVER_LINES_TRANSFORM =
    "pointer-events-none absolute bottom-[6%] left-[64%] z-[2] h-[34%] w-auto max-w-none origin-bottom -translate-x-[40%] translate-y-[4%] rotate-[135deg] select-none opacity-0 transition-opacity duration-200 group-hover:opacity-100";

export function MarketingHowItWorks({
    audience,
    routes,
    howItWorks,
    advertiserCouriers,
}: {
    audience: MarketingAudience;
    routes: MarketingHomeRoutes;
    howItWorks?: MarketingHowItWorks;
    /** Set on /esek: cards use the API copy and the popups read couriers_pool. */
    advertiserCouriers?: MarketingAdvertiserCourier[];
}) {
    const isCourier = audience === "courier";
    const [profileId, setProfileId] = useState<string | null>(null);
    const advertiser: AdvertiserHowItWorks | undefined = advertiserCouriers
        ? { couriers: advertiserCouriers, onOpenCourier: setProfileId }
        : undefined;
    const profileCourier =
        advertiserCouriers?.find((courier) => courier.id === profileId) ?? null;
    const [openKey, setOpenKey] = useState<MarketingHowItWorksStepKey | null>(
        null,
    );
    const openStep =
        howItWorks?.steps.find((step) => step.key === openKey) ?? null;

    // Figma 418:486 (שליח) tells the courier story; the customer frames tell the advertiser one.
    const courierSteps = (howItWorks?.steps ?? []).map((step, index) => ({
        title:
            step.card_title ||
            t(`marketing.courierHowItWorks.step${index + 1}Title`),
        body:
            step.card_body ||
            t(`marketing.courierHowItWorks.step${index + 1}Body`),
        mark: STEP_MARKS[index] ?? STEP_MARKS[0],
    }));
    const steps =
        (isCourier || advertiser) && courierSteps.length === 3
            ? courierSteps
            : isCourier
              ? [
                    {
                        title: t("marketing.courierHowItWorks.step1Title"),
                        body: t("marketing.courierHowItWorks.step1Body"),
                        mark: STEP_MARKS[0],
                    },
                    {
                        title: t("marketing.courierHowItWorks.step2Title"),
                        body: t("marketing.courierHowItWorks.step2Body"),
                        mark: STEP_MARKS[1],
                    },
                    {
                        title: t("marketing.courierHowItWorks.step3Title"),
                        body: t("marketing.courierHowItWorks.step3Body"),
                        mark: STEP_MARKS[2],
                    },
                ]
              : [
                    {
                        title: t("marketing.howItWorks.step1Title"),
                        body: t("marketing.howItWorks.step1Body"),
                        mark: STEP_MARKS[0],
                    },
                    {
                        title: t("marketing.howItWorks.step2Title"),
                        body: t("marketing.howItWorks.step2Body"),
                        mark: STEP_MARKS[1],
                    },
                    {
                        title: t("marketing.howItWorks.step3Title"),
                        body: t("marketing.howItWorks.step3Body"),
                        mark: STEP_MARKS[2],
                    },
                ];

    return (
        <section
            id="how"
            className="relative overflow-hidden bg-sabo-surface px-4 py-10 md:px-8 md:py-14"
        >
            {/* Figma 1512 artboard content width ≈ 1352 (3×422 cards + gaps + side inset) */}
            <div className="relative mx-auto w-full max-w-[1352px]">
                {/* Figma Group 22 (top-left) + Group 23 (bottom-right); same SVG. pb lets bottom burst peek past cards. */}
                <div className="relative pb-[clamp(3rem,7vw,5.5rem)]">
                    <img
                        src="/images/marketing/how-burst.svg"
                        alt=""
                        aria-hidden
                        className="pointer-events-none absolute -top-2 left-0 z-0 h-[clamp(8rem,16vw,18rem)] w-auto max-w-[min(42%,24rem)] select-none"
                    />
                    <img
                        src="/images/marketing/how-burst.svg"
                        alt=""
                        aria-hidden
                        className="pointer-events-none absolute right-0 bottom-0 z-0 h-[clamp(8rem,16vw,18rem)] w-auto max-w-[min(42%,24rem)] translate-x-[6%] select-none"
                    />

                    <h2 className="relative z-10 text-start font-marketing text-[clamp(2rem,4.2vw,5rem)] leading-none font-extrabold text-sabo-black">
                        {t("marketing.howItWorks.heading")}
                    </h2>

                    <div className="relative z-10 mt-5 grid gap-4 sm:mt-6 sm:gap-5 md:grid-cols-3 md:gap-9">
                        {steps.map((step, index) => {
                            const stepKey = howItWorks
                                ? howItWorksStepKeyAt(index)
                                : null;
                            const cardClassName =
                                "group relative flex aspect-[422/509] max-h-[509px] w-full flex-col overflow-hidden rounded-sabo-card border border-black/5 bg-white text-center shadow-sabo-card focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sabo-yellow";
                            const body = (
                                <>
                                    <div className="relative z-10 px-5 pt-6 sm:px-6 sm:pt-7 md:px-7 md:pt-8">
                                        <h3 className="text-[clamp(1.25rem,1.9vw,2rem)] leading-tight font-bold text-sabo-dark">
                                            {step.title}
                                        </h3>
                                        <p className="mx-auto mt-2 max-w-[22rem] text-[clamp(1rem,1.3vw,1.125rem)] leading-snug font-light text-black">
                                            {step.body}
                                        </p>
                                    </div>

                                    {/* Rest: dark padded 01/02/03; ~40% height, mild clip, lean to visual right */}
                                    <img
                                        src={step.mark.rest}
                                        alt=""
                                        aria-hidden
                                        className={`${NUMBER_TRANSFORM} opacity-100 group-hover:opacity-0`}
                                    />
                                    {/* Hover: yellow single digit 1/2/3 — every card */}
                                    <img
                                        src={step.mark.hover}
                                        alt=""
                                        aria-hidden
                                        className={`${NUMBER_TRANSFORM} opacity-0 group-hover:opacity-100`}
                                    />

                                    {/* Figma Group 23 hover lines — lower trailing side, slight intrusion over digit */}
                                    <img
                                        src="/images/marketing/how-num-hover-lines.svg"
                                        alt=""
                                        aria-hidden
                                        className={HOVER_LINES_TRANSFORM}
                                    />
                                </>
                            );

                            if (stepKey) {
                                return (
                                    <button
                                        key={step.title}
                                        type="button"
                                        onClick={() => setOpenKey(stepKey)}
                                        className={cardClassName}
                                    >
                                        {body}
                                    </button>
                                );
                            }

                            return (
                                <article key={step.title} className={cardClassName}>
                                    {body}
                                </article>
                            );
                        })}
                    </div>
                </div>

                <div className="relative z-10 mt-2 text-center sm:mt-3">
                    <MarketingPillLink
                        href={
                            isCourier
                                ? routes.registerCourier
                                : routes.registerBusiness
                        }
                    >
                        {isCourier
                            ? t("marketing.cta.registerCourier")
                            : t("marketing.cta.publishNow")}
                    </MarketingPillLink>
                </div>
            </div>

            {howItWorks ? (
                <MarketingHowItWorksDialog
                    step={openStep}
                    routes={routes}
                    advertiser={advertiser}
                    onClose={() => setOpenKey(null)}
                />
            ) : null}
            {advertiser ? (
                <CourierProfileDialog
                    courier={profileCourier}
                    registerHref={routes.registerBusiness}
                    onClose={() => setProfileId(null)}
                />
            ) : null}
        </section>
    );
}
