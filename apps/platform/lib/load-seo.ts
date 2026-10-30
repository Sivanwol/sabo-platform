import { ServiceCode } from "@sabo/ts-contracts";
import { correlationHeaders } from "./correlation";
import { readEnvelope } from "./envelope";
import { metadataFor, type SeoFields } from "./seo";

function fallbackSeo(key: string): SeoFields {
    return { title: key, description: key };
}

/** Loads SEO for a page key from platform-api. Falls back when the API is unavailable. */
export async function loadSeo(key: string): Promise<SeoFields> {
    const base = process.env.PLATFORM_API_URL;
    if (!base) {
        return fallbackSeo(key);
    }

    try {
        const response = await fetch(`${base}/api/seo/pages/${key}`, {
            headers: correlationHeaders(),
            next: { tags: ["seo"], revalidate: 600 },
        });
        const body = (await response.json()) as {
            status: boolean;
            service: number;
            data: SeoFields | null;
            errors: { code: never; message: string }[];
        };

        return readEnvelope(body, ServiceCode.GUEST_SEO_PAGE_SHOW);
    } catch {
        // ponytail: seo_pages may not exist until domain migrate; upgrade once seed lands
        return fallbackSeo(key);
    }
}

export { metadataFor };
