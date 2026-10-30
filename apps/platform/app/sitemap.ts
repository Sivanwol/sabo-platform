import type { MetadataRoute } from "next";
import { marketingRoutes } from "@/lib/marketing-routes";

/** ponytail: static public routes only; CMS pages join once the API exposes a published-slug list. */
export default function sitemap(): MetadataRoute.Sitemap {
    const origin = (process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");
    const routes = marketingRoutes();

    return [routes.home, routes.couriers, routes.advertisers, routes.terms, routes.privacy, routes.cookies].map(
        (path) => ({ url: `${origin}${path}`, changeFrequency: "weekly" }),
    );
}
