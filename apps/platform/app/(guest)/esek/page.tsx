import type { Metadata } from "next";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "לקוח",
    description: "Sabo — לקוח",
    keywords: "sabo,משלוחים",
});

/** Public page `landing.esek`. Visual design waits for the new Figma frames. */
export default function Page() {
    return (
        <section>
            <h1>לקוח</h1>
            <p data-page-key="landing.esek">לקוח</p>
        </section>
    );
}
