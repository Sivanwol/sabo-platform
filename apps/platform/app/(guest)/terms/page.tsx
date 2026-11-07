import type { Metadata } from "next";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";

export async function generateMetadata(): Promise<Metadata> {
    return headToMetadata((await loadHead("terms")).head);
}

/** Public page `terms`. Visual design waits for the new Figma frames. */
export default async function Page() {
    const seo = await loadHead("terms");

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <section>
                <h1>{seo.title || "תנאי שימוש"}</h1>
                <p data-page-key="special.terms">{seo.description || "תנאי שימוש"}</p>
            </section>
        </>
    );
}
