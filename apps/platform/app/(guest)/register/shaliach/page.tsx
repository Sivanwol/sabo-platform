import type { Metadata } from "next";
import { RegistrationFlow } from "@/components/auth/registration-flow";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";

export async function generateMetadata(): Promise<Metadata> {
    return headToMetadata((await loadHead("register.shaliach")).head);
}

/** Public page `register.shaliach` — passwordless registration (source=shaliach). */
export default async function Page() {
    const seo = await loadHead("register.shaliach");

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <RegistrationFlow initialSource="shaliach" title={seo.title || "הרשמת שליח"} />
        </>
    );
}
