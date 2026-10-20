"use client";

import { motion, useReducedMotion } from "motion/react";
import { useState } from "react";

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
import type { MarketingAudience } from "@/types/marketing";

type MarketingHomePageProps = {
    home: MarketingHomePayload;
    routes: MarketingHomeRoutes;
    title: string;
};

export function MarketingHomePage({ home, routes, title }: MarketingHomePageProps) {
    const reduceMotion = useReducedMotion();
    const [audience, setAudience] = useState<MarketingAudience>("none");

    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            <div className="relative">
                <MarketingHeader routes={routes} />
                <MarketingHero audience={audience} onAudienceChange={setAudience} routes={routes} />
            </div>
            <MarketingCalculator audience={audience} payload={home} routes={routes} />
            <MarketingAdPreview />
            <MarketingHowItWorks audience={audience} routes={routes} />
            <MarketingFaq faqs={home.faqs} />
            <motion.div
                key={audience}
                initial={reduceMotion ? false : { opacity: 0 }}
                animate={{ opacity: 1 }}
                transition={{ duration: 0.28 }}
            >
                {audience === "none" ? (
                    <MarketingAudienceChoice
                        audience={audience}
                        onAudienceChange={setAudience}
                        routes={routes}
                    />
                ) : null}
                <MarketingShipTypes audience={audience} />
                {shouldShowMarketingCourierBenefits(audience) ? <MarketingCourierBenefits /> : null}
            </motion.div>
            <MarketingDeliveries
                audience={audience}
                deliveries={home.deliveries}
                intervalSeconds={home.carousel_interval_seconds}
                routes={routes}
            />
            <MarketingCourierCarousel
                key={audience === "courier" ? "courier" : "city-first"}
                audience={audience}
                couriers={home.couriers}
                cities={home.cities}
                intervalSeconds={home.carousel_interval_seconds}
            />
            <MarketingRecommendations audience={audience} recommendations={home.recommendations} />
            <MarketingWorkDashboard
                audience={audience}
                onAudienceChange={setAudience}
                courierHref={routes.couriers}
            />
            <MarketingPackages
                audience={audience}
                courierPackages={home.packages.courier}
                customerPackages={home.packages.customer}
                section={home.packages.section}
                onAudienceChange={setAudience}
                routes={routes}
            />
            <MarketingQuestions faqs={home.faqs} />
            <MarketingCtaBanner routes={routes} />
            <MarketingFooter contact={home.contact} routes={routes} />
        </MarketingPageShell>
    );
}
