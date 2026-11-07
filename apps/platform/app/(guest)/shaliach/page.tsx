import type { Metadata } from "next";
import { MarketingCouriersPage } from "@/components/marketing/marketing-couriers-page";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";
import { marketingRoutes } from "@/lib/marketing-routes";

export async function generateMetadata(): Promise<Metadata> {
    "use cache";

    return headToMetadata((await loadHead("landing.shaliach")).head);
}

export default async function Page() {
    "use cache";

    const seo = await loadHead("landing.shaliach");

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <MarketingCouriersPage routes={marketingRoutes()} title={seo.title} />
        </>
    );
}
