# Platform frontend (`apps/platform`)

Next.js is the **only** user-facing frontend. End users never receive HTML, Inertia, or Filament from `platform-api`, `domain`, or `backoffice`.

## App layout

| Area | Path | Role |
|------|------|------|
| Route group | `app/(guest)/` | Public marketing, legal, registration entry |
| Root layout | `app/layout.tsx` | Global chrome, fonts, RTL |
| API route | `app/api/revalidate/route.ts` | On-demand cache invalidation (called by `platform-api`) |

Guest routes today include `/`, `/shaliach`, `/esek`, `/register/*`, `/terms`, `/privacy`, `/cookies`, `/accessibility`. Internal links for marketing live in `lib/marketing-routes.ts` (Next paths, not API paths).

## Components

- **`components/ui/`** — shared controls (Button, Input, Label, etc.). Use these on pages; avoid raw ad-hoc form markup.
- **`components/marketing/`** — homepage and audience-specific sections (hero, FAQ, packages, courier carousel, etc.).
- **`components/motion/`** — Motion (motion.dev) tokens and variants; prefer this for animation.

## Tokens and styling

- **Tailwind v4** via `app/globals.css` (`@import "tailwindcss"`, `@theme inline` for semantic colors/fonts).
- **Motion tokens** — `components/motion/tokens.ts` (durations, easings).
- Match Sabo Figma; static assets under `public/images/marketing/` (and courier subfolder where needed).

## i18n

- Copy lives in `lib/i18n/messages.ts` (Hebrew-first product).
- `lib/i18n/he.ts` exposes `t(path, vars?)` for components.
- User-visible strings belong in messages, not hardcoded in pages (except temporary placeholders).

## Data loading

All server data goes through **`lib/` loaders** that call **`platform-api`** only:

1. `fetch` to `{PLATFORM_API_URL}/api/...`
2. Parse JSON **`{ status, service, data, errors }`** envelope
3. **`readEnvelope(body, ServiceCode.*)`** from `lib/envelope.ts` — asserts `status`, matching `service`, and non-null `data`
4. **Zod** parse into typed payloads (e.g. `lib/load-marketing.ts`, `lib/load-seo.ts`)

Shared **`ServiceCode` / `ErrorCode`** come from `@sabo/ts-contracts` — no magic numbers in app code.

Example marketing fetch uses Next cache tag **`marketing`**: `next: { tags: ["marketing"] }`.

## Revalidation

`platform-api` POSTs to `/api/revalidate` with `REVALIDATE_TOKEN` (`Authorization: Bearer` or `x-revalidate-token`) and body `{ "tags": ["marketing", "seo"] }`. Loaders should tag fetches consistently so invalidation clears the right pages.

## Forbidden

- Rendering user UI in **`platform-api`**, **`domain`**, or **`backoffice`** (JSON/gRPC/Filament staff UI only there).
- Calling **`domain`** or **`backoffice`** directly from Next (no gRPC, no Filament URLs for product flows).
- Bypassing the envelope or inventing parallel API shapes in the frontend.

## Related docs

- [Chain of responsibility](./chain-of-responsibility.md)
- [Caching](./caching.md)
- [Pages and URLs](./pages-and-urls.md)
