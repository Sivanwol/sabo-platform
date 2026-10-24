# sabo-platform

Sabo monorepo. Work on **`develop`** — `main` is production.

| App | Role |
|-----|------|
| [`apps/domain`](apps/domain) | Sole Postgres owner; gRPC only |
| [`apps/platform-api`](apps/platform-api) | JSON API only (no Blade/Inertia UI) |
| [`apps/backoffice`](apps/backoffice) | Filament staff UI |
| [`apps/platform`](apps/platform) | Next.js — the only user-facing frontend |

Deploy / Railway notes: [`.railway/`](.railway/). Agent notes: [`AGENTS.md`](AGENTS.md). Docs: [`docs/README.md`](docs/README.md).

The previous repo [`sabo-simple-board`](https://github.com/Sivanwol/sabo-simple-board) is archived legacy. Use this repo on `develop`.

