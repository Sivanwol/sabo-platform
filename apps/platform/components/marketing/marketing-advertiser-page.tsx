"use client";

import { safeJsonLd } from "@sabo/content-blocks/safe-json-ld";
import { CourierFaqHighlights } from "@/components/marketing/courier-faq-highlights";
import { CourierHero } from "@/components/marketing/courier-hero";
import { CourierShipTypes } from "@/components/marketing/courier-ship-types";
import { MarketingAdPreview } from "@/components/marketing/marketing-ad-preview";
import { MarketingAdvertiserCouriers } from "@/components/marketing/marketing-advertiser-couriers";
import { MarketingCtaBanner } from "@/components/marketing/marketing-cta-banner";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { MarketingHowItWorks } from "@/components/marketing/marketing-how-it-works";
import { MarketingPackages } from "@/components/marketing/marketing-packages";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { MarketingQuestions } from "@/components/marketing/marketing-questions";
import { MarketingRecommendations } from "@/components/marketing/marketing-recommendations";
import { MarketingWorkDashboard } from "@/components/marketing/marketing-work-dashboard";
import { useMarketingAdvertiser } from "@/components/marketing/use-marketing-advertiser";
import { advertiserJsonLd } from "@/lib/advertiser-json-ld";
import type { MarketingHomeRoutes } from "@/lib/marketing-routes";

type MarketingAdvertiserPageProps = {
    routes: MarketingHomeRoutes;
    title: string;
    description?: string;
};

function SectionSkeleton({ className }: { className?: string }) {
    return (
        <div
            className={`animate-pulse bg-sabo-surface-muted ${className ?? "h-64 w-full"}`}
            aria-hidden
        />
    );
}

/**
 * /esek (Figma 386:76). Fetches in the browser like /shaliach so the Docker
 * build does not call a live PLATFORM_API_URL that may not expose advertiser yet.
 */
export function MarketingAdvertiserPage({
    routes,
    title,
    description = "",
}: MarketingAdvertiserPageProps) {
    const { data, isLoading, error } = useMarketingAdvertiser();

    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            {data ? (
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{
                        __html: safeJsonLd({
                            "@context": "https://schema.org",
                            "@graph": advertiserJsonLd({
                                siteUrl: process.env.NEXT_PUBLIC_SITE_URL ?? "",
                                path: routes.advertisers,
                                title,
                                description,
                                plans: data.packages.customer,
                                faqs: data.faqs,
                            }),
                        }),
                    }}
                />
            ) : null}

            <div className="relative">
                <MarketingHeader routes={routes} showAudienceLinks={false} />
                <CourierHero routes={routes} variant="advertiser" />
            </div>

            {error ? (
                <p className="px-4 py-10 text-center text-sabo-red" role="alert">
                    {error}
                </p>
            ) : null}

            {isLoading || !data ? (
                <>
                    <SectionSkeleton className="h-80" />
                    <SectionSkeleton className="h-72" />
                    <SectionSkeleton className="h-64" />
                    <SectionSkeleton className="h-96" />
                    <SectionSkeleton className="h-80" />
                    <SectionSkeleton className="h-[28rem]" />
                </>
            ) : (
                <>
                    <MarketingAdPreview
                        variant="advertiser"
                        offers={data.ad_preview.offers}
                        closing={data.ad_preview.closing}
                    />
                    <MarketingHowItWorks
                        audience="customer"
                        routes={routes}
                        howItWorks={data.how_it_works}
                        advertiserCouriers={data.couriers_pool}
                    />
                    <CourierFaqHighlights items={data.faq_highlights} />
                    <CourierShipTypes variant="advertiser" />
                    <MarketingAdvertiserCouriers
                        cities={data.cities}
                        couriers={data.couriers_pool}
                        vehicleTypes={data.vehicle_types}
                        intervalSeconds={data.carousel_interval_seconds}
                        registerHref={routes.registerBusiness}
                    />
                    <MarketingRecommendations
                        audience="customer"
                        alwaysShow
                        recommendations={data.recommendations}
                    />
                    <MarketingWorkDashboard
                        audience="customer"
                        workDashboard={data.work_dashboard}
                    />
                    <MarketingPackages
                        audience="customer"
                        courierPackages={data.packages.courier}
                        customerPackages={data.packages.customer}
                        section={data.packages.section}
                        promo={data.promo}
                        compareHref={`${routes.couriers}#prices`}
                        routes={routes}
                    />
                    <MarketingQuestions faqs={data.faqs} />
                    <MarketingCtaBanner routes={routes} variant="advertiser" />
                    <MarketingFooter contact={data.contact} routes={routes} />
                </>
            )}
        </MarketingPageShell>
    );
}
