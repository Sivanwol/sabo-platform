import type { Metadata } from "next";
import { MarketingAdvertiserPage } from "@/components/marketing/marketing-advertiser-page";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";
import { marketingRoutes } from "@/lib/marketing-routes";

const SEO_KEY = "landing.esek";

export async function generateMetadata(): Promise<Metadata> {
    "use cache";

    return headToMetadata((await loadHead(SEO_KEY)).head);
}

export default async function Page() {
    "use cache";

    const seo = await loadHead(SEO_KEY);

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <MarketingAdvertiserPage
                routes={marketingRoutes()}
                title={seo.title}
                description={seo.description}
            />
        </>
    );
}
