import type { Metadata } from "next";
import { MarketingLoginPage } from "@/components/marketing/marketing-login-page";
import { marketingRoutes } from "@/lib/marketing-routes";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "התחברות",
    description: "Sabo — התחברות",
    keywords: "sabo,משלוחים,התחברות",
});

/** Public login placeholder: header + footer until auth UI exists. */
export default function Page() {
    return (
        <MarketingLoginPage
            contact={{ email: null, phone: null }}
            routes={marketingRoutes()}
            title="התחברות"
        />
    );
}
