"use client";

import { CourierFaqHighlights } from "@/components/marketing/courier-faq-highlights";
import { CourierHero } from "@/components/marketing/courier-hero";
import { MarketingAdPreview } from "@/components/marketing/marketing-ad-preview";
import { MarketingCourierBenefits } from "@/components/marketing/marketing-courier-benefits";
import { MarketingCtaBanner } from "@/components/marketing/marketing-cta-banner";
import { MarketingDeliveries } from "@/components/marketing/marketing-deliveries";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { MarketingHowItWorks } from "@/components/marketing/marketing-how-it-works";
import { MarketingPackages } from "@/components/marketing/marketing-packages";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { MarketingQuestions } from "@/components/marketing/marketing-questions";
import { MarketingShipTypes } from "@/components/marketing/marketing-ship-types";
import { MarketingWorkDashboard } from "@/components/marketing/marketing-work-dashboard";
import { useMarketingCouriers } from "@/components/marketing/use-marketing-couriers";
import type { MarketingHomeRoutes } from "@/lib/marketing-routes";

type MarketingCouriersPageProps = {
    routes: MarketingHomeRoutes;
    title: string;
};

function SectionSkeleton({ className }: { className?: string }) {
    return (
        <div
            className={`animate-pulse bg-sabo-surface-muted ${className ?? "h-64 w-full"}`}
            aria-hidden
        />
    );
}

export function MarketingCouriersPage({
    routes,
    title,
}: MarketingCouriersPageProps) {
    const { data, isLoading, error } = useMarketingCouriers();

    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            <div className="relative">
                <MarketingHeader routes={routes} showAudienceLinks={false} />
                <CourierHero routes={routes} />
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
                    <SectionSkeleton className="h-96" />
                    <SectionSkeleton className="h-72" />
                </>
            ) : (
                <>
                    <MarketingAdPreview
                        variant="courier"
                        offers={data.ad_preview.offers}
                    />
                    <MarketingHowItWorks
                        audience="courier"
                        routes={routes}
                        howItWorks={data.how_it_works}
                    />
                    <CourierFaqHighlights items={data.faq_highlights} />
                    <MarketingShipTypes audience="courier" />
                    <MarketingCourierBenefits variant="landing" />
                    <MarketingDeliveries
                        audience="courier"
                        deliveries={data.deliveries}
                        intervalSeconds={data.carousel_interval_seconds}
                        routes={routes}
                    />
                    <MarketingWorkDashboard
                        audience="courier"
                        workDashboard={data.work_dashboard}
                    />
                    <MarketingPackages
                        audience="courier"
                        courierPackages={data.packages.courier}
                        customerPackages={data.packages.customer}
                        section={data.packages.section}
                        promo={data.promo}
                        routes={routes}
                        compareHref={`${routes.advertisers}#prices`}
                    />
                    <MarketingQuestions faqs={data.faqs} />
                    <MarketingCtaBanner routes={routes} variant="courier" />
                    <MarketingFooter contact={data.contact} routes={routes} />
                </>
            )}
        </MarketingPageShell>
    );
}
