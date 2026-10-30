import type { Metadata } from "next";
import { MarketingAdvertiserPage } from "@/components/marketing/marketing-advertiser-page";
import { marketingRoutes } from "@/lib/marketing-routes";
import { loadSeo, metadataFor } from "@/lib/load-seo";

const SEO_KEY = "landing.esek";

export async function generateMetadata(): Promise<Metadata> {
    "use cache";

    return metadataFor(await loadSeo(SEO_KEY));
}

export default async function Page() {
    "use cache";

    const seo = await loadSeo(SEO_KEY);

    return (
        <MarketingAdvertiserPage
            routes={marketingRoutes()}
            title={seo.title}
            description={seo.description}
        />
    );
}
