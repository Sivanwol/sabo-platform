import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  transpilePackages: ["@sabo/ts-contracts", "@sabo/content-blocks"],
  cacheComponents: true,
  partialPrefetching: true,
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
