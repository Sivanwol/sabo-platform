import { safeJsonLd } from "@sabo/content-blocks/safe-json-ld";
import type { Metadata } from "next";
import { MarketingAdvertiserPage } from "@/components/marketing/marketing-advertiser-page";
import { advertiserJsonLd } from "@/lib/advertiser-json-ld";
import { loadMarketingAdvertiser } from "@/lib/load-marketing";
import { loadSeo, metadataFor } from "@/lib/load-seo";
import { marketingRoutes } from "@/lib/marketing-routes";

const SEO_KEY = "landing.esek";

export async function generateMetadata(): Promise<Metadata> {
    "use cache";

    return metadataFor(await loadSeo(SEO_KEY));
}

export default async function Page() {
    "use cache";

    const [data, seo] = await Promise.all([
        loadMarketingAdvertiser(),
        loadSeo(SEO_KEY),
    ]);
    const routes = marketingRoutes();

    return (
        <>
            <script
                type="application/ld+json"
                dangerouslySetInnerHTML={{
                    __html: safeJsonLd({
                        "@context": "https://schema.org",
                        "@graph": advertiserJsonLd({
                            siteUrl: process.env.NEXT_PUBLIC_SITE_URL ?? "",
                            path: routes.advertisers,
                            title: seo.title,
                            description: seo.description,
                            plans: data.packages.customer,
                            faqs: data.faqs,
                        }),
                    }),
                }}
            />
            <MarketingAdvertiserPage data={data} routes={routes} title={seo.title} />
        </>
    );
}
