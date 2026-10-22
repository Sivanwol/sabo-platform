import type { Metadata } from "next";
import { MarketingLoginPage } from "@/components/marketing/marketing-login-page";
import { loadMarketingHome } from "@/lib/load-marketing";
import { marketingRoutes } from "@/lib/marketing-routes";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "התחברות",
    description: "Sabo — התחברות",
    keywords: "sabo,משלוחים,התחברות",
});

/** Public login placeholder: header + footer until auth UI exists. */
export default async function Page() {
    const home = await loadMarketingHome();
    const routes = marketingRoutes();

    return (
        <MarketingLoginPage
            contact={home.contact}
            routes={routes}
            title="התחברות"
        />
    );
}
