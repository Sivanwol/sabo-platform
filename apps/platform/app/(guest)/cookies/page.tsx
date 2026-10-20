import type { Metadata } from "next";
import { metadataFor } from "@/lib/seo";

export const metadata: Metadata = metadataFor({
    title: "עוגיות",
    description: "Sabo — עוגיות",
    keywords: "sabo,משלוחים",
});

/** Public page `special.cookies`. Visual design waits for the new Figma frames. */
export default function Page() {
    return (
        <section>
            <h1>עוגיות</h1>
            <p data-page-key="special.cookies">עוגיות</p>
        </section>
    );
}
