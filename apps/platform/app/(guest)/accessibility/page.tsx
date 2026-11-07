import type { Metadata } from "next";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";

export async function generateMetadata(): Promise<Metadata> {
    return headToMetadata((await loadHead("accessibility")).head);
}

/** Public page `accessibility`. Visual design waits for the new Figma frames. */
export default async function Page() {
    const seo = await loadHead("accessibility");

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <section>
                <h1>{seo.title || "הצהרת נגישות"}</h1>
                <p data-page-key="special.accessibility">{seo.description || "הצהרת נגישות"}</p>
            </section>
        </>
    );
}
