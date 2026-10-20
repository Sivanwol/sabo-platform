# Chain of responsibility

Four deployable apps; one direction for user traffic, strict boundaries for everything else.

## Request flow

```mermaid
flowchart LR
  Browser -->|HTTPS| Platform["platform (Next.js)"]
  Platform -->|HTTP JSON envelope| PlatformAPI["platform-api"]
  PlatformAPI -->|gRPC| Domain["domain"]
  Backoffice["backoffice (Filament)"] -->|gRPC| Domain
  Backoffice -->|gRPC / internal RPC| PlatformAPI
  PlatformAPI -->|POST /api/revalidate| Platform
```

## Per app

| App | Owns | May call | Must not | Called by |
|-----|------|----------|----------|-----------|
| **platform** | Next routes, UI, i18n, static assets, client/server components | **platform-api** (HTTP JSON only) | domain, backoffice; direct DB | Browser |
| **platform-api** | REST JSON API, jobs, scheduler, integrations, envelope responses | **domain** (gRPC) | End-user views/Blade/Inertia/React; direct DB | platform, backoffice (internal) |
| **domain** | Postgres schema, migrations, Eloquent, domain rules | — (DB only) | HTTP to browsers; Filament UI | platform-api, backoffice |
| **backoffice** | Filament staff UI | **domain** (gRPC), **platform-api** (internal RPC e.g. file upload, cache invalidation) | End-user pages; direct DB | Staff browsers |

## Rules (short)

- **Single user frontend:** `apps/platform` only.
- **Single DB owner:** `apps/domain` only.
- **platform-api:** JSON API only — never add views for end users.
- **backoffice:** Filament only — staff operations, not customer UI.
- **Contracts:** `ServiceCode` / `ErrorCode` / RPC names from shared packages — one source of truth.

## Revalidation side path

When marketing or SEO content changes (often after backoffice → domain → platform-api cache flush), **platform-api** calls Next **`POST /api/revalidate`** so tagged RSC/cache entries refresh. See [caching.md](./caching.md).

## Related

- [architecture.md](./architecture.md)
- [communication.md](./communication.md)
- [reference/communication.md](./reference/communication.md)
