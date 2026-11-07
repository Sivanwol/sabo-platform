import type { Metadata } from "next";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";

export async function generateMetadata(): Promise<Metadata> {
    return headToMetadata((await loadHead("privacy")).head);
}

/** Public page `privacy`. Visual design waits for the new Figma frames. */
export default async function Page() {
    const seo = await loadHead("privacy");

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <section>
                <h1>{seo.title || "פרטיות"}</h1>
                <p data-page-key="special.privacy">{seo.description || "פרטיות"}</p>
            </section>
        </>
    );
}
