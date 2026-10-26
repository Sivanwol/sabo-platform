# Railway IaC (Sabu)

TypeScript Infrastructure as Code for the Sabu Railway project.

```bash
npm install
railway link   # project Sabu, environment develop
railway config plan
railway config apply
```

Service Dockerfile paths (set in Railway Build settings if the CLI plan does not cover them):

| Service | Dockerfile |
| --- | --- |
| domain | `apps/domain/Dockerfile` |
| platform-api | `apps/platform-api/Dockerfile` |
| platform-worker | `apps/platform-api/Dockerfile` |
| platform-scheduler | `apps/platform-api/Dockerfile` |
| backoffice | `apps/backoffice/Dockerfile` |
| platform | `apps/platform/Dockerfile` |

Do not delete Postgres, Redis, Develop File Storage, or nightwatch-agent from this file.

Laravel services clear caches on deploy/boot (`php artisan optimize:clear` in Docker CMD / worker·scheduler start). Domain migrations stay manual — do not auto-migrate on boot.
