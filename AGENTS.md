# Sabo monorepo

| App | Role |
|-----|------|
| `apps/domain` | Sole Postgres owner; gRPC only |
| `apps/platform-api` | JSON API only; never add views/Blade/Inertia/React |
| `apps/backoffice` | Filament staff UI only |
| `apps/platform` | Next.js — the only user-facing frontend |

Docs: [docs/README.md](./docs/README.md) · [docs/chain-of-responsibility.md](./docs/chain-of-responsibility.md)

<!-- graphify-rules-start (managed by `graphify init`) -->
## Use Graphify before grep

This repository is indexed by Graphify: a code graph over its call, dependency, and test structure, exposed through a connected Graphify MCP server. Before reaching for grep or reading files, use the Graphify tools your MCP client lists (their exact names and descriptions are in the server's tool list) for what the graph knows and a text search does not:

- find where a symbol, function, or class is defined (instead of grepping for it)
- understand how something works, or where a behavior is handled
- find who calls a function, or what it calls
- see what a change affects (its blast radius) and which tests cover it
- map a file's dependencies and dependents

Fall back to grep or file reads only for what the graph does not model: literal string or comment matches, non-indexed files, or reading a file you have already located. If no Graphify tools are listed, check the MCP server connection.
<!-- graphify-rules-end -->

## Learned User Preferences

- Default PR base is `develop`; `main` is production — never open or target PRs against `main` unless explicitly asked
- Backoffice UI copy must be Hebrew; do not leave English strings in staff-facing surfaces
- Prefer thorough root-cause fixes over patchwork; verify builds and related apps before calling work done
- Staff/transactional email must use Sabo branding (logo from `apps/platform` public assets, theme, tone) — not default Laravel mail chrome
- Staff CLI relies on console/root access; do not invent an extra CLI secret for routine staff user commands
- Never remove the last remaining superuser via staff CLI
- Prefer clear, labeled staff UI explanations; avoid opaque A/B choices and copy that implies history can rewind in place; staff «log as» opens the platform with an identity bar (name + who), a user-card popup, and quick exit/suspend
- Content editor layout: definition, main settings, and SEO are tabs above the editor, not a side-by-side pane. Do not add screen-mode switches (הגדרות מסך / מסך ראשי)
- Never rebuild shared components (the marketing footer included): reuse as-is in editor/preview; prefer icon packages (e.g. React Icons) over hand-authored SVGs; footer credit («Built by Devco») stays last after icons/columns; footer contact (email, phone, WhatsApp) always from general settings and must remain visible; registration/login shells omit header/footer but keep Built by Devco and the accessibility badge
- Public pages use the open-source `accessibility` overlay (Hebrew icon toolbar for font size and related tools) on the guest shell. Do not build a custom toolbar. Keyboard and tab access is required across the site
- Marketing Figma landings must wire the full exported image set under `apps/platform/public/images/marketing/` into page mocks — no empty asset URLs, single-placeholder stubs, or popups/sections that diverge from Figma
- Whenever `AGENTS.md` is edited, include it in the commit for the work that edited it. Do not leave a memory update unstaged or for a later commit

## Learned Workspace Facts

- Only `apps/domain` may touch Postgres; backoffice and platform-api must not run direct DB queries
- Domain owns data/queries only — no mail or production mail-provider keys. Mail is requestor-owned: backoffice/platform fetch domain data, then platform-api sends over gRPC; retries and delivery status live in platform-api. Templates live in platform-api (admin vs platform); local/develop uses the default server mailer (Mailpit), never Resend; production is Resend/SendGrid (SES/AWS out of scope)
- Platform auth is passwordless OTP via SMS (GlobalSMS; local/develop may use Mailpit-compatible SMS), ~1-week session; `/shaliach` and `/esek` share the same registration/login flow; user types feed backoffice registration stats (daily/weekly/totals)
- Railway PR environments share the `develop` database — do not provision a copied DB per PR
- Run migrations on the domain service/instance only; CD/deploy should clear app caches (e.g. OPcache) so instances do not serve stale code
- Canonical GitHub repo is `sabo-platform`; `sabo-simple-board` is archived legacy; `simple_deliver_platform` is legacy naming — point Graphify/tooling at `sabo-platform` and ignore legacy names when wiring new services
- `apps/platform` is the Railway `platform-web` service (Next.js); courier (שליח) landing is `/shaliach`; advertiser (מפרסם) landing is `/esek`; home header/hero CTAs must interconnect these landings (no dead ends); backoffice `/` redirects to `/admin`; support PostHog (Cloud EU) and Sentry; prefer Motion (`motion.dev`) for UI motion where useful
- After PHP/Node security releases, pin patched versions in Dockerfiles and CI, and confirm Railway `develop` services are running that pin — do not leave floating majors
- `platform-api` is JSON/API-only (empty web index); use Clockwork/API debugging, not a web UI; propagate correlation/`SOURCE` IDs across platform → platform-api → domain (and schedulers) for observability
- Public CMS/content pages are slug-routed; staff preview must render without the editor shell; backoffice CMS links use the public platform URL, not localhost; do not send placeholder slugs (e.g. `__placeholder__`) to content APIs
- Content page versions are append-only: restore creates a new revision rather than rewinding in place; live edit supports jumping versions for preview and prompts to create a new version when editing from a point
- Platform Docker dev serves `node_modules` from the `platform_node_modules` volume, so a host install does not update the running app. A `node_modules` directory inside bind-mounted `packages/content-blocks` makes Turbopack reload-loop
