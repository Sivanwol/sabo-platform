"use client";

import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { useEffect, useLayoutEffect, useRef, useState } from "react";

/** Marks controls that change audience so we can snapshot scroll before focus scrolls. */
export const AUDIENCE_SCROLL_ANCHOR = "data-audience-scroll-anchor";

import { MarketingAdPreview } from "@/components/marketing/marketing-ad-preview";
import { MarketingAudienceChoice } from "@/components/marketing/marketing-audience-choice";
import { MarketingCalculator } from "@/components/marketing/marketing-calculator";
import {
    MarketingCourierBenefits,
    shouldShowMarketingCourierBenefits,
} from "@/components/marketing/marketing-courier-benefits";
import { MarketingCourierCarousel } from "@/components/marketing/marketing-courier-carousel";
import { MarketingCtaBanner } from "@/components/marketing/marketing-cta-banner";
import { MarketingDeliveries } from "@/components/marketing/marketing-deliveries";
import { MarketingFaq } from "@/components/marketing/marketing-faq";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { MarketingHero } from "@/components/marketing/marketing-hero";
import { MarketingHowItWorks } from "@/components/marketing/marketing-how-it-works";
import { MarketingPackages } from "@/components/marketing/marketing-packages";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { MarketingQuestions } from "@/components/marketing/marketing-questions";
import { MarketingRecommendations } from "@/components/marketing/marketing-recommendations";
import { MarketingShipTypes } from "@/components/marketing/marketing-ship-types";
import { MarketingWorkDashboard } from "@/components/marketing/marketing-work-dashboard";
import type { MarketingHomeRoutes } from "@/lib/marketing-routes";
import type { MarketingHomePayload } from "@/lib/load-marketing";
import type {
    MarketingAudience,
    MarketingAudienceChangeHandler,
} from "@/types/marketing";

const AUDIENCE_CROSSFADE_S = 0.28;

type MarketingHomePageProps = {
    home: MarketingHomePayload;
    routes: MarketingHomeRoutes;
    title: string;
};

export function MarketingHomePage({ home, routes, title }: MarketingHomePageProps) {
    const reduceMotion = useReducedMotion();
    const [audience, setAudience] = useState<MarketingAudience>("none");
    const scrollAnchorRef = useRef<{ top: number; element: HTMLElement } | null>(
        null,
    );

    // Focus scrolls the control into view before `click`, which poisons a
    // click-time getBoundingClientRect snapshot. Arm on pointerdown/keydown.
    const armedAnchorRef = useRef<{
        top: number;
        element: HTMLElement;
    } | null>(null);

    useEffect(() => {
        const armFromEvent = (event: Event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }
            if (
                event instanceof KeyboardEvent &&
                event.key !== "Enter" &&
                event.key !== " "
            ) {
                return;
            }
            const control = target.closest(`[${AUDIENCE_SCROLL_ANCHOR}]`);
            if (!(control instanceof HTMLElement)) {
                return;
            }
            const section = control.closest("section");
            if (!(section instanceof HTMLElement)) {
                return;
            }
            armedAnchorRef.current = {
                element: section,
                top: section.getBoundingClientRect().top,
            };
        };
        document.addEventListener("pointerdown", armFromEvent, true);
        document.addEventListener("keydown", armFromEvent, true);
        return () => {
            document.removeEventListener("pointerdown", armFromEvent, true);
            document.removeEventListener("keydown", armFromEvent, true);
        };
    }, []);

    const changeAudience: MarketingAudienceChangeHandler = (next, source) => {
        if (armedAnchorRef.current) {
            scrollAnchorRef.current = armedAnchorRef.current;
            armedAnchorRef.current = null;
        } else if (source) {
            const section = source.closest("section");
            if (section instanceof HTMLElement) {
                scrollAnchorRef.current = {
                    element: section,
                    top: section.getBoundingClientRect().top,
                };
            }
        }
        setAudience(next);
    };

    const settleGenerationRef = useRef(0);

    useLayoutEffect(() => {
        const anchor = scrollAnchorRef.current;
        if (!anchor) {
            return;
        }
        // Consume immediately so a late finish() from a prior settle cannot
        // wipe the next toggle's armed anchor.
        scrollAnchorRef.current = null;
        const targetTop = anchor.top;
        const element = anchor.element;
        const generation = ++settleGenerationRef.current;
        const root = document.documentElement;
        const previousOverflowAnchor = root.style.overflowAnchor;
        // Browser scroll anchoring + our restore double-correct; disable while settling.
        root.style.overflowAnchor = "none";

        const restore = () => {
            const delta = element.getBoundingClientRect().top - targetTop;
            if (Math.abs(delta) > 0.5) {
                window.scrollTo(window.scrollX, window.scrollY + delta);
                return true;
            }
            return false;
        };

        // React commit is only the first shift; popLayout exit/enter keeps
        // moving sections above the anchor after layout.
        restore();

        let raf = 0;
        let idleFrames = 0;
        const endAt = performance.now() + 1200;
        const finish = () => {
            if (settleGenerationRef.current !== generation) {
                return;
            }
            root.style.overflowAnchor = previousOverflowAnchor;
        };
        const tick = (now: number) => {
            if (settleGenerationRef.current !== generation) {
                return;
            }
            if (restore()) {
                idleFrames = 0;
            } else {
                idleFrames += 1;
            }
            if (idleFrames < 5 && now < endAt) {
                raf = requestAnimationFrame(tick);
            } else {
                finish();
            }
        };
        raf = requestAnimationFrame(tick);
        return () => {
            cancelAnimationFrame(raf);
            if (settleGenerationRef.current === generation) {
                root.style.overflowAnchor = previousOverflowAnchor;
            }
        };
    }, [audience]);

    const shipTypesKey =
        audience === "courier"
            ? "ship-courier"
            : audience === "customer"
              ? "ship-customer"
              : "ship-none";

    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            <div className="relative">
                <MarketingHeader routes={routes} />
                <MarketingHero
                    audience={audience}
                    onAudienceChange={changeAudience}
                    routes={routes}
                />
            </div>
            <MarketingCalculator audience={audience} payload={home} routes={routes} />
            <MarketingAdPreview />
            <MarketingHowItWorks audience={audience} routes={routes} />
            <MarketingFaq faqs={home.faqs} />
            <AnimatePresence mode="popLayout" initial={false}>
                {audience === "none" ? (
                    <motion.div
                        key="audience-choice"
                        layout
                        initial={reduceMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={reduceMotion ? undefined : { opacity: 0 }}
                        transition={{
                            duration: reduceMotion ? 0 : AUDIENCE_CROSSFADE_S,
                        }}
                    >
                        <MarketingAudienceChoice
                            audience={audience}
                            onAudienceChange={changeAudience}
                            routes={routes}
                        />
                    </motion.div>
                ) : null}
            </AnimatePresence>
            <AnimatePresence mode="popLayout" initial={false}>
                <motion.div
                    key={shipTypesKey}
                    layout
                    initial={reduceMotion ? false : { opacity: 0 }}
                    animate={{ opacity: 1 }}
                    exit={reduceMotion ? undefined : { opacity: 0 }}
                    transition={{
                        duration: reduceMotion ? 0 : AUDIENCE_CROSSFADE_S,
                    }}
                >
                    <MarketingShipTypes audience={audience} />
                    {shouldShowMarketingCourierBenefits(audience) ? (
                        <MarketingCourierBenefits />
                    ) : null}
                </motion.div>
            </AnimatePresence>
            <MarketingDeliveries
                audience={audience}
                deliveries={home.deliveries}
                intervalSeconds={home.carousel_interval_seconds}
                routes={routes}
            />
            <MarketingCourierCarousel
                audience={audience}
                couriers={home.couriers}
                cities={home.cities}
                intervalSeconds={home.carousel_interval_seconds}
            />
            <MarketingRecommendations audience={audience} recommendations={home.recommendations} />
            <MarketingWorkDashboard
                audience={audience}
                onAudienceChange={changeAudience}
                courierHref={routes.couriers}
            />
            <MarketingPackages
                audience={audience}
                courierPackages={home.packages.courier}
                customerPackages={home.packages.customer}
                section={home.packages.section}
                onAudienceChange={changeAudience}
                routes={routes}
            />
            <MarketingQuestions faqs={home.faqs} />
            <MarketingCtaBanner routes={routes} />
            <MarketingFooter contact={home.contact} routes={routes} />
        </MarketingPageShell>
    );
}
