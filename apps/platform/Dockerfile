# syntax=docker/dockerfile:1

FROM node:22 AS base

RUN corepack enable && corepack prepare pnpm@11.17.0 --activate

WORKDIR /app
COPY packages/ts-contracts /packages/ts-contracts
COPY apps/platform /app

ENV CI=true

FROM base AS development

RUN pnpm install

EXPOSE 3000

CMD ["pnpm", "run", "dev", "--hostname", "0.0.0.0"]

FROM base AS production

ARG NEXT_PUBLIC_PLATFORM_API_URL
ENV NEXT_PUBLIC_PLATFORM_API_URL=${NEXT_PUBLIC_PLATFORM_API_URL} \
    NODE_ENV=production

RUN pnpm install --frozen-lockfile \
    && pnpm run build

EXPOSE 3000

CMD ["pnpm", "run", "start", "--hostname", "0.0.0.0", "--port", "3000"]
