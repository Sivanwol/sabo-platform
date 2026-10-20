# Architecture

Sabo is a **monorepo of four apps** plus shared packages (`packages/`, `@sabo/ts-contracts`, PHP contracts). User traffic never hits Laravel views for product UI.

## Apps

| App | Stack | Responsibility |
|-----|-------|----------------|
| `apps/platform` | Next.js | Only customer-facing frontend |
| `apps/platform-api` | Laravel | HTTP JSON API, orchestration, cache, revalidate hooks |
| `apps/domain` | Laravel | Sole Postgres owner; gRPC handlers |
| `apps/backoffice` | Laravel + Filament | Staff admin; no direct DB |

## Data and control flow

1. **Browser → platform (Next)** — SSR/RSC, static assets, Hebrew UI.
2. **platform → platform-api** — `fetch` + envelope `{ status, service, data, errors }`.
3. **platform-api → domain** — gRPC for reads/writes and domain logic.
4. **Staff → backoffice → domain / platform-api** — CRUD and side effects (e.g. invalidate marketing cache, trigger Next revalidation).

Domain does not serve browsers. platform-api does not render product pages.

## Shared contracts

- API **`service`** field = generated **`ServiceCode`** enum.
- Errors use **`ErrorCode`** from the same contract packages.
- gRPC method names and payloads align with **`sabo/php-contracts`** / domain handlers (e.g. `MarketingHandler`).

## Local runtime

`docker-compose.yml` wires **platform**, **platform-api**, **domain**, **backoffice**, Postgres, Redis, MinIO. Platform receives `PLATFORM_API_URL=http://platform-api:8000`.

## Deeper reading

- [chain-of-responsibility.md](./chain-of-responsibility.md) — diagram and may/may-not table
- [platform-frontend.md](./platform-frontend.md) — Next conventions
- [communication.md](./communication.md) — protocols and env vars
