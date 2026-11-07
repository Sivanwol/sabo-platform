import type { Metadata } from "next";
import { cacheTag } from "next/cache";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { ContentPageView } from "@/components/content/content-page-view";
import { contentMetadata } from "@/lib/content/metadata";
import {
    CONTENT_STATIC_PLACEHOLDER_SLUG,
    loadContentFooter,
    loadContentPage,
} from "@/lib/load-content";

type PageProps = { params: Promise<{ slug: string }> };

/** Cache Components needs one known param to validate the route; real slugs render on first visit. */
export function generateStaticParams() {
    return [{ slug: CONTENT_STATIC_PLACEHOLDER_SLUG }];
}

async function getPublished(slug: string) {
    "use cache";
    cacheTag("content");

    const [page, footer] = await Promise.all([loadContentPage(slug), loadContentFooter()]);

    return { page, footer };
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
    const { slug } = await params;
    const { page } = await getPublished(slug);

    // contentMetadata prefers page.head from platform-api when present.
    return page ? contentMetadata(page) : { robots: { index: false } };
}

async function PublishedPage({ params }: PageProps) {
    const { slug } = await params;
    const { page, footer } = await getPublished(slug);

    if (!page) {
        notFound();
    }

    return <ContentPageView page={page} footer={footer} />;
}

/** CMS page at `/{slug}`. Static routes under `(guest)` keep priority over this segment. */
export default function Page(props: PageProps) {
    return (
        <Suspense fallback={null}>
            <PublishedPage {...props} />
        </Suspense>
    );
}
