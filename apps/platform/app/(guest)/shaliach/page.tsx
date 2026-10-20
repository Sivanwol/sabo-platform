import type { Metadata } from "next";
import { MarketingCouriersPage } from "@/components/marketing/marketing-couriers-page";
import { marketingRoutes } from "@/lib/marketing-routes";
import { loadSeo, metadataFor } from "@/lib/load-seo";

export async function generateMetadata(): Promise<Metadata> {
    "use cache";

    return metadataFor(await loadSeo("landing.shaliach"));
}

export default async function Page() {
    "use cache";

    const seo = await loadSeo("landing.shaliach");

    return (
        <MarketingCouriersPage routes={marketingRoutes()} title={seo.title} />
    );
}
