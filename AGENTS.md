# Sabo monorepo

| App | Role |
|-----|------|
| `apps/domain` | Sole Postgres owner; gRPC only |
| `apps/platform-api` | JSON API only; never add views/Blade/Inertia/React |
| `apps/backoffice` | Filament staff UI only |
| `apps/platform` | Next.js — the only user-facing frontend |

Docs: [docs/README.md](./docs/README.md) · [docs/chain-of-responsibility.md](./docs/chain-of-responsibility.md)
