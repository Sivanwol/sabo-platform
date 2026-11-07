import type { Metadata } from "next";
import { MarketingHomePage } from "@/components/marketing/marketing-home-page";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { loadMarketingHome } from "@/lib/load-marketing";
import { marketingRoutes } from "@/lib/marketing-routes";
import { headToMetadata, loadHead } from "@/lib/head";

export async function generateMetadata(): Promise<Metadata> {
    "use cache";

    return headToMetadata((await loadHead("home")).head);
}

export default async function Page() {
    "use cache";

    const [home, seo] = await Promise.all([loadMarketingHome(), loadHead("home")]);

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <MarketingHomePage home={home} routes={marketingRoutes()} title={seo.title} />
        </>
    );
}
