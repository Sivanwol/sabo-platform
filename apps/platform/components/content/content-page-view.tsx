import { Render } from "@puckeditor/core";
import { contentBlocksConfig } from "@sabo/content-blocks/config";
import { safeJsonLd } from "@sabo/content-blocks/safe-json-ld";
import { MarketingFooter } from "@/components/marketing/marketing-footer";
import { MarketingHeader } from "@/components/marketing/marketing-header";
import { MarketingPageShell } from "@/components/marketing/marketing-page-shell";
import { contentJsonLd } from "@/lib/content/json-ld";
import type { ContentFooter, ContentPage } from "@/lib/content/types";
import { marketingRoutes } from "@/lib/marketing-routes";

type ContentPageViewProps = {
    page: ContentPage;
    footer: ContentFooter;
    preview?: boolean;
};

/** CMS page: marketing header, shared Puck blocks, marketing footer with CMS links. */
export function ContentPageView({ page, footer, preview = false }: ContentPageViewProps) {
    const routes = marketingRoutes();
    const siteUrl = process.env.NEXT_PUBLIC_SITE_URL ?? "";

    return (
        <MarketingPageShell title={page.seo.title || page.title} cookiesHref={routes.cookies}>
            {preview ? (
                <div
                    className="sticky top-0 z-50 bg-sabo-yellow px-4 py-2 text-center text-sm font-semibold text-sabo-black"
                    role="status"
                >
                    תצוגה מקדימה — הדף אינו ציבורי
                </div>
            ) : (
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{
                        __html: safeJsonLd({
                            "@context": "https://schema.org",
                            "@graph": contentJsonLd(page, siteUrl),
                        }),
                    }}
                />
            )}

            <div className="@container/page relative min-h-[5.5rem] bg-gradient-to-b from-sabo-cream to-white pt-4 pb-4">
                <MarketingHeader routes={routes} showAudienceLinks={false} />
            </div>

            <article className="@container/page mx-auto w-full max-w-none px-4 pb-16 @5xl/page:max-w-5xl @3xl/page:px-8">
                <Render config={contentBlocksConfig} data={page.content} />
            </article>

            <MarketingFooter
                contact={footer.contact ?? { email: null, phone: null, whatsapp: null }}
                routes={routes}
                cmsLinks={footer.links}
            />
        </MarketingPageShell>
    );
}
