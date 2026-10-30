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
import type { MarketingAdvertiserPayload } from "@/lib/load-marketing";
import type { MarketingHomeRoutes } from "@/lib/marketing-routes";

type MarketingAdvertiserPageProps = {
    data: MarketingAdvertiserPayload;
    routes: MarketingHomeRoutes;
    title: string;
};

/**
 * /esek (Figma 386:76). Reuses the courier landing sections through explicit
 * `variant`/`audience` props, so `/` and `/shaliach` keep their own look.
 * The advertiser has no audience toggle: packages and the dashboard are fixed to
 * the customer side, and the courier plans sit behind a link to /shaliach#prices.
 */
export function MarketingAdvertiserPage({
    data,
    routes,
    title,
}: MarketingAdvertiserPageProps) {
    return (
        <MarketingPageShell title={title} cookiesHref={routes.cookies}>
            <div className="relative">
                <MarketingHeader routes={routes} showAudienceLinks={false} />
                <CourierHero routes={routes} variant="advertiser" />
            </div>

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
        </MarketingPageShell>
    );
}
