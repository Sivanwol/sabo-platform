/**
 * Sabu develop stack — Infrastructure as Code.
 *
 * Apply with: `railway link` then `railway config plan` / `railway config apply`.
 * Postgres, Redis, Develop File Storage, and nightwatch-agent are preserved.
 * Set each service's Dockerfile Path in Railway Build settings:
 *   domain/platform-api/worker/scheduler → apps/{domain|platform-api}/Dockerfile
 *   backoffice → apps/backoffice/Dockerfile
 *   platform → apps/platform/Dockerfile
 * Domain must build the `production` stage (no migrate-on-boot). That is the
 * Dockerfile's final stage, so leaving Docker Target empty is correct.
 *
 * PR environments (Project Settings → Environments):
 *   - Enable PR environments with base environment `develop`
 *   - Enable Focused PR environments so Postgres is skipped when nothing
 *     references `${{Postgres.*}}` (domain uses a preserved public DB URL)
 * Set domain DB_URL once in develop to the Postgres public proxy URL. PR
 * copies keep that value and do not get a fresh database volume.
 */
import {
    bucket,
    defineRailway,
    github,
    group,
    image,
    postgres,
    preserve,
    project,
    redis,
    service,
} from "railway/iac";

const REPO = "Sivanwol/sabo-platform";
const BRANCH = "develop";

function nightwatchEnv(agent: { env: Record<string, unknown> }) {
    return {
        NIGHTWATCH_ENABLED: "true",
        NIGHTWATCH_TOKEN: agent.env.NIGHTWATCH_TOKEN,
        NIGHTWATCH_INGEST_URI: agent.env.RAILWAY_PRIVATE_DOMAIN,
        NIGHTWATCH_REQUEST_SAMPLE_RATE: "0.1",
        LOG_CHANNEL: "stack",
        LOG_STACK: "stderr,nightwatch",
        LOG_LEVEL: "info",
    };
}

function bucketEnv(storage: { env: Record<string, unknown> }) {
    return {
        AWS_ACCESS_KEY_ID: storage.env.ACCESS_KEY_ID,
        AWS_SECRET_ACCESS_KEY: storage.env.SECRET_ACCESS_KEY,
        AWS_DEFAULT_REGION: storage.env.REGION,
        AWS_BUCKET: storage.env.BUCKET,
        AWS_ENDPOINT: storage.env.ENDPOINT,
        AWS_URL: storage.env.ENDPOINT,
        AWS_USE_PATH_STYLE_ENDPOINT: "true",
        AWS_VISIBILITY: "private",
        FILESYSTEM_DISK: "s3",
        FILESYSTEM_UPLOADS_DISK: "s3",
        FILESYSTEM_PRIVATE_DISK: "s3",
    };
}

export default defineRailway(() => {
    const db = postgres("Postgres");
    const cache = redis("Redis");
    const storage = bucket("Develop File Storage", { region: "ams" });

    const nightwatchAgent = service("nightwatch-agent", {
        source: image("laravelphp/nightwatch-agent"),
        env: {
            NIGHTWATCH_ENABLED: preserve(),
            NIGHTWATCH_TOKEN: preserve(),
        },
    });

    const domain = service("domain", {
        source: github(REPO, { branch: BRANCH }),
        env: {
            APP_NAME: "Sabo Domain",
            APP_ENV: "develop",
            APP_DEBUG: "false",
            APP_KEY: preserve(),
            APP_URL: "http://domain.railway.internal",
            DB_CONNECTION: "pgsql",
            // Public proxy URL of develop Postgres (not ${{Postgres.DATABASE_URL}}).
            // preserve() keeps the same URL on PR environment copies.
            DB_URL: preserve(),
            DOMAIN_GRPC_LISTEN: "tcp://[::]:9001",
            QUEUE_CONNECTION: "database",
            CACHE_STORE: "database",
            SESSION_DRIVER: "database",
            TELESCOPE_ENABLED: "false",
            ...bucketEnv(storage),
            ...nightwatchEnv(nightwatchAgent),
            // Append :2407 in Railway after apply — IaC string concat on refs is limited.
            NIGHTWATCH_INGEST_URI: preserve(),
        },
    });

    const platformApi = service("platform-api", {
        source: github(REPO, { branch: BRANCH }),
        env: {
            APP_NAME: "Sabo Platform API",
            APP_ENV: "develop",
            APP_DEBUG: "false",
            APP_KEY: preserve(),
            APP_URL: preserve(),
            DOMAIN_GRPC_ADDR: domain.env.RAILWAY_PRIVATE_DOMAIN,
            PLATFORM_API_GRPC_LISTEN: "tcp://[::]:9002",
            REDIS_URL: cache.env.REDIS_URL,
            REDIS_CLIENT: "phpredis",
            QUEUE_CONNECTION: "redis",
            CACHE_STORE: "redis",
            SESSION_DRIVER: "redis",
            NEXT_REVALIDATE_URL: preserve(),
            REVALIDATE_TOKEN: preserve(),
            TELESCOPE_ENABLED: "false",
            ...bucketEnv(storage),
            ...nightwatchEnv(nightwatchAgent),
            NIGHTWATCH_INGEST_URI: preserve(),
        },
    });

    const platformWorker = service("platform-worker", {
        source: github(REPO, { branch: BRANCH }),
        start: "php artisan optimize:clear && php artisan queue:work --sleep=3 --tries=3 --max-time=3600",
        env: {
            APP_NAME: "Sabo Platform Worker",
            APP_ENV: "develop",
            APP_DEBUG: "false",
            APP_KEY: preserve(),
            DOMAIN_GRPC_ADDR: domain.env.RAILWAY_PRIVATE_DOMAIN,
            REDIS_URL: cache.env.REDIS_URL,
            REDIS_CLIENT: "phpredis",
            QUEUE_CONNECTION: "redis",
            CACHE_STORE: "redis",
            TELESCOPE_ENABLED: "false",
            ...bucketEnv(storage),
            ...nightwatchEnv(nightwatchAgent),
            NIGHTWATCH_INGEST_URI: preserve(),
        },
    });

    const platformScheduler = service("platform-scheduler", {
        source: github(REPO, { branch: BRANCH }),
        start: "php artisan optimize:clear && php artisan schedule:work",
        env: {
            APP_NAME: "Sabo Platform Scheduler",
            APP_ENV: "develop",
            APP_DEBUG: "false",
            APP_KEY: preserve(),
            DOMAIN_GRPC_ADDR: domain.env.RAILWAY_PRIVATE_DOMAIN,
            REDIS_URL: cache.env.REDIS_URL,
            REDIS_CLIENT: "phpredis",
            QUEUE_CONNECTION: "redis",
            CACHE_STORE: "redis",
            TELESCOPE_ENABLED: "false",
            ...bucketEnv(storage),
            ...nightwatchEnv(nightwatchAgent),
            NIGHTWATCH_INGEST_URI: preserve(),
        },
    });

    const backoffice = service("backoffice", {
        source: github(REPO, { branch: BRANCH }),
        env: {
            APP_NAME: "Sabo Backoffice",
            APP_ENV: "develop",
            APP_DEBUG: "false",
            APP_KEY: preserve(),
            // Must be the public https:// domain — http APP_URL makes Filament
            // emit mixed-content asset URLs on Railway's TLS edge.
            APP_URL: preserve(),
            APP_LOCALE: "he",
            APP_FALLBACK_LOCALE: "he",
            // Staff auth and all data go through domain gRPC — no Postgres URL.
            DOMAIN_GRPC_ADDR: domain.env.RAILWAY_PRIVATE_DOMAIN,
            PLATFORM_API_GRPC_ADDR: platformApi.env.RAILWAY_PRIVATE_DOMAIN,
            // Public https origin of the Next.js site, for content page previews.
            PLATFORM_PUBLIC_URL: preserve(),
            REDIS_URL: cache.env.REDIS_URL,
            REDIS_CLIENT: "phpredis",
            QUEUE_CONNECTION: "redis",
            CACHE_STORE: "redis",
            SESSION_DRIVER: "redis",
            TELESCOPE_ENABLED: "false",
            ...nightwatchEnv(nightwatchAgent),
            NIGHTWATCH_INGEST_URI: preserve(),
        },
    });

    // Named platform-web in Railway until the old Platform service is removed.
    // PLATFORM_API_URL must be this environment's public platform-api host (not
    // railway.internal, and not develop's URL on PR copies) so Next prerender
    // hits the matching API. load-content.ts adds https:// when the scheme is missing.
    const platform = service("platform-web", {
        source: github(REPO, { branch: BRANCH }),
        env: {
            APP_ENV: "develop",
            PLATFORM_API_URL: platformApi.env.RAILWAY_PUBLIC_DOMAIN,
            NEXT_PUBLIC_PLATFORM_API_URL: platformApi.env.RAILWAY_PUBLIC_DOMAIN,
            REVALIDATE_TOKEN: preserve(),
        },
    });

    return project("Sabu", {
        resources: [
            group("Data", [db, cache, storage]),
            group("Backend", [
                domain,
                platformApi,
                platformWorker,
                platformScheduler,
                nightwatchAgent,
            ]),
            group("Apps", [platform, backoffice]),
        ],
    });
});
