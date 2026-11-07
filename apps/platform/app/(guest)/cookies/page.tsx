import type { Metadata } from "next";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";

export async function generateMetadata(): Promise<Metadata> {
    return headToMetadata((await loadHead("cookies")).head);
}

/** Public page `cookies`. Visual design waits for the new Figma frames. */
export default async function Page() {
    const seo = await loadHead("cookies");

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <section>
                <h1>{seo.title || "עוגיות"}</h1>
                <p data-page-key="special.cookies">{seo.description || "עוגיות"}</p>
            </section>
        </>
    );
}
