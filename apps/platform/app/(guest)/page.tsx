import type { Metadata } from "next";
import { MarketingHomePage } from "@/components/marketing/marketing-home-page";
import { loadMarketingHome } from "@/lib/load-marketing";
import { marketingRoutes } from "@/lib/marketing-routes";
import { loadSeo, metadataFor } from "@/lib/load-seo";

export async function generateMetadata(): Promise<Metadata> {
    "use cache";

    return metadataFor(await loadSeo("home"));
}

export default async function Page() {
    "use cache";

    const [home, seo] = await Promise.all([loadMarketingHome(), loadSeo("home")]);

    return <MarketingHomePage home={home} routes={marketingRoutes()} title={seo.title} />;
}
