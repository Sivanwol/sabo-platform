import type { Metadata } from "next";
import { MarketingLoginPage } from "@/components/marketing/marketing-login-page";
import { marketingRoutes } from "@/lib/marketing-routes";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "התחברות",
    description: "Sabo — התחברות",
    keywords: "sabo,משלוחים,התחברות",
});

/** Public passwordless OTP login. */
export default function Page() {
    return (
        <MarketingLoginPage
            routes={marketingRoutes()}
            title="התחברות"
        />
    );
}
