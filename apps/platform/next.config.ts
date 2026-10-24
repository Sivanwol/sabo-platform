import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  transpilePackages: ["@sabo/ts-contracts", "@sabo/content-blocks"],
  cacheComponents: true,
  partialPrefetching: true,
  async headers() {
    // The preview URL carries a bearer token; keep it out of Referer headers.
    return [{ source: "/preview/:path*", headers: [{ key: "Referrer-Policy", value: "no-referrer" }] }];
  },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
