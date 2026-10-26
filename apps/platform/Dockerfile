# syntax=docker/dockerfile:1

FROM node:24.22.1 AS base

RUN corepack enable && corepack prepare pnpm@11.17.0 --activate

WORKDIR /app
COPY packages/ts-contracts /packages/ts-contracts
COPY packages/content-blocks /packages/content-blocks
COPY apps/platform /app

ENV CI=true

FROM base AS development

RUN pnpm install

EXPOSE 3000

CMD ["pnpm", "run", "dev", "--hostname", "0.0.0.0"]

FROM base AS production

# Railway only injects service vars into Dockerfile builds when declared as ARG.
# PLATFORM_API_URL must be a publicly reachable URL — railway.internal is not
# available on the build host while Next prerenders "use cache" pages.
ARG PLATFORM_API_URL
ARG NEXT_PUBLIC_PLATFORM_API_URL
ENV PLATFORM_API_URL=${PLATFORM_API_URL} \
    NEXT_PUBLIC_PLATFORM_API_URL=${NEXT_PUBLIC_PLATFORM_API_URL} \
    NODE_ENV=production

RUN pnpm install --frozen-lockfile \
    && pnpm run build

EXPOSE 3000

CMD ["pnpm", "run", "start", "--hostname", "0.0.0.0", "--port", "3000"]
