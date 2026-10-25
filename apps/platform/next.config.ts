import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  transpilePackages: ["@sabo/ts-contracts", "@sabo/content-blocks"],
  // Dev: Playwright and some tools hit 127.0.0.1 while Next serves as localhost.
  allowedDevOrigins: ["127.0.0.1"],
  cacheComponents: true,
  partialPrefetching: true,
  async headers() {
    // The preview URL carries a bearer token; keep it out of Referer headers.
    return [{ source: "/preview/:path*", headers: [{ key: "Referrer-Policy", value: "no-referrer" }] }];
  },
  turbopack: {
    // Package "import" points at CommonJS; production Turbopack needs the UMD bundle.
    resolveAlias: {
      accessibility: "accessibility/dist/main.bundle.js",
    },
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
