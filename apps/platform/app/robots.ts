import type { MetadataRoute } from "next";

/** Railway develop and PR environments also run NODE_ENV=production, so the environment name decides. */
function isProduction(): boolean {
    return (
        process.env.NODE_ENV === "production" &&
        (process.env.RAILWAY_ENVIRONMENT_NAME ?? "production") === "production"
    );
}

export default function robots(): MetadataRoute.Robots {
    const origin = (process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");

    if (!isProduction()) {
        return { rules: { userAgent: "*", disallow: "/" } };
    }

    return {
        rules: { userAgent: "*", allow: "/", disallow: ["/preview/", "/api/"] },
        sitemap: `${origin}/sitemap.xml`,
    };
}
