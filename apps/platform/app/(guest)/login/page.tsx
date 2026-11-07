import type { Metadata } from "next";
import { MarketingLoginPage } from "@/components/marketing/marketing-login-page";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";
import { marketingRoutes } from "@/lib/marketing-routes";

export async function generateMetadata(): Promise<Metadata> {
    return headToMetadata((await loadHead("login")).head);
}

/** Public passwordless OTP login. */
export default async function Page() {
    const seo = await loadHead("login");

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <MarketingLoginPage routes={marketingRoutes()} title={seo.title || "התחברות"} />
        </>
    );
}
