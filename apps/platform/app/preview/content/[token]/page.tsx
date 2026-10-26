import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { connection } from "next/server";
import { Suspense } from "react";
import { DraftStudio } from "@/components/content/draft-studio";
import { loadContentFooter, loadContentPreview } from "@/lib/load-content";

type PageProps = { params: Promise<{ token: string }> };

/** Draft previews are never indexed and never cached. */
export const metadata: Metadata = {
    title: "תצוגה מקדימה",
    robots: { index: false, follow: false },
};

async function PreviewPage({ params }: PageProps) {
    // Per-request correlation ids and a never-cached token fetch: opt out of prerendering.
    await connection();
    const { token } = await params;
    const [page, footer] = await Promise.all([loadContentPreview(token), loadContentFooter()]);

    if (!page) {
        notFound();
    }

    // A view token opens the same studio locked to Live; an edit token can change and save the draft.
    return <DraftStudio token={token} page={page} footer={footer} editable={page.editable === true} />;
}

export default function Page(props: PageProps) {
    return (
        <Suspense fallback={null}>
            <PreviewPage {...props} />
        </Suspense>
    );
}
