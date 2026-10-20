import type { Metadata } from "next";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "הצהרת נגישות",
    description: "Sabo — הצהרת נגישות",
    keywords: "sabo,משלוחים",
});

/** Public page `special.accessibility`. Visual design waits for the new Figma frames. */
export default function Page() {
    return (
        <section>
            <h1>הצהרת נגישות</h1>
            <p data-page-key="special.accessibility">הצהרת נגישות</p>
        </section>
    );
}
