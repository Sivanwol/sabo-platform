import type { Metadata } from "next";
import { RegistrationFlow } from "@/components/auth/registration-flow";
import { HeadJsonLd } from "@/components/seo/head-json-ld";
import { headToMetadata, loadHead } from "@/lib/head";

export async function generateMetadata(): Promise<Metadata> {
    return headToMetadata((await loadHead("register.esek")).head);
}

/** Public page `register.esek` — passwordless registration (source=esek). */
export default async function Page() {
    const seo = await loadHead("register.esek");

    return (
        <>
            <HeadJsonLd head={seo.head} />
            <RegistrationFlow initialSource="esek" title={seo.title || "הרשמת לקוח"} />
        </>
    );
}
