<?php

namespace App\Grpc;

use App\Models\StaffUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Generated\PageKey;
use Sabo\Contracts\GrpcClient;
use Sabo\Contracts\Staff\StaffActor;

/**
 * Staff data reads. Rows come from the domain over gRPC, never from Eloquent.
 */
final class DomainGateway
{
    public function __construct(
        private readonly GrpcClient $client = new GrpcClient,
        private readonly ?DomainClient $domain = null,
    ) {}

    /**
     * Homepage user totals and 7-day signup series. Cached 60s in Redis.
     *
     * @return array{
     *     total_users: int,
     *     weekly_total: int,
     *     businesses: int,
     *     private_customers: int,
     *     couriers: int,
     *     daily: list<array{date: string, total: int, businesses: int, private_customers: int, couriers: int}>
     * }
     */
    public function userStats(): array
    {
        return Cache::remember('backoffice:user-stats', 60, function (): array {
            $result = $this->backofficeCall('StaffDashboardService', 'GetUserStats', []);

            return [
                'total_users' => (int) ($result['total_users'] ?? 0),
                'weekly_total' => (int) ($result['weekly_total'] ?? 0),
                'businesses' => (int) ($result['businesses'] ?? 0),
                'private_customers' => (int) ($result['private_customers'] ?? 0),
                'couriers' => (int) ($result['couriers'] ?? 0),
                'daily' => array_values(array_map(
                    static fn (array $row): array => [
                        'date' => (string) ($row['date'] ?? ''),
                        'total' => (int) ($row['total'] ?? 0),
                        'businesses' => (int) ($row['businesses'] ?? 0),
                        'private_customers' => (int) ($row['private_customers'] ?? 0),
                        'couriers' => (int) ($row['couriers'] ?? 0),
                    ],
                    $result['daily'] ?? [],
                )),
            ];
        });
    }

    /**
     * Staff login check. Password is verified on the domain only.
     *
     * @return array{user_id: string, name: string, email: string, roles: list<string>, mfa_required: bool}
     */
    public function authenticateStaff(string $email, string $password, string $deviceKey = ''): array
    {
        $result = $this->client->call(
            'IdentityService',
            'AuthenticateStaff',
            'BACKOFFICE',
            fn (): array => $this->domain()->call('IdentityService', 'AuthenticateStaff', 'BACKOFFICE', [
                'email' => $email,
                'password' => $password,
                'device_key' => $deviceKey,
            ]),
        );

        return [
            'user_id' => (string) ($result['user_id'] ?? ''),
            'name' => (string) ($result['name'] ?? ''),
            'email' => (string) ($result['email'] ?? $email),
            'roles' => array_values(array_map('strval', $result['roles'] ?? [])),
            'mfa_required' => (bool) ($result['mfa_required'] ?? false),
        ];
    }

    /**
     * Issue MFA OTP on domain. Requestor must email via platform-api.
     *
     * @return array{cooldown_seconds: int, email: string, name: string, code: string, expires_minutes: int}
     */
    public function sendStaffLoginCode(string $userId): array
    {
        $result = $this->client->call(
            'IdentityService',
            'SendStaffLoginCode',
            'BACKOFFICE',
            fn (): array => $this->domain()->call('IdentityService', 'SendStaffLoginCode', 'BACKOFFICE', [
                'user_id' => $userId,
            ]),
        );

        return [
            'cooldown_seconds' => (int) ($result['cooldown_seconds'] ?? 0),
            'email' => (string) ($result['email'] ?? ''),
            'name' => (string) ($result['name'] ?? ''),
            'code' => (string) ($result['code'] ?? ''),
            'expires_minutes' => (int) ($result['expires_minutes'] ?? 10),
        ];
    }

    /**
     * @return array{found: bool, email: string, name: string, token: string}
     */
    public function requestPasswordReset(string $email): array
    {
        $result = $this->client->call(
            'IdentityService',
            'RequestPasswordReset',
            'BACKOFFICE',
            fn (): array => $this->domain()->call('IdentityService', 'RequestPasswordReset', 'BACKOFFICE', [
                'email' => $email,
            ]),
        );

        return [
            'found' => (bool) ($result['found'] ?? false),
            'email' => (string) ($result['email'] ?? ''),
            'name' => (string) ($result['name'] ?? ''),
            'token' => (string) ($result['token'] ?? ''),
        ];
    }

    public function confirmPasswordReset(string $email, string $token, string $password, string $passwordConfirmation): void
    {
        $this->client->call(
            'IdentityService',
            'ConfirmPasswordReset',
            'BACKOFFICE',
            fn (): array => $this->domain()->call('IdentityService', 'ConfirmPasswordReset', 'BACKOFFICE', [
                'email' => $email,
                'token' => $token,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ]),
        );
    }

    public function changePassword(string $currentPassword, string $password, string $passwordConfirmation): void
    {
        $this->backofficeCall('IdentityService', 'ChangePassword', [
            'current_password' => $currentPassword,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ]);
    }

    /**
     * @return array{user_id: string, name: string, email: string, roles: list<string>, mfa_required: bool}
     */
    public function verifyStaffLoginCode(string $userId, string $code, string $deviceKey = ''): array
    {
        $result = $this->client->call(
            'IdentityService',
            'VerifyStaffLoginCode',
            'BACKOFFICE',
            fn (): array => $this->domain()->call('IdentityService', 'VerifyStaffLoginCode', 'BACKOFFICE', [
                'user_id' => $userId,
                'code' => $code,
                'device_key' => $deviceKey,
            ]),
        );

        return [
            'user_id' => (string) ($result['user_id'] ?? ''),
            'name' => (string) ($result['name'] ?? ''),
            'email' => (string) ($result['email'] ?? ''),
            'roles' => array_values(array_map('strval', $result['roles'] ?? [])),
            'mfa_required' => (bool) ($result['mfa_required'] ?? false),
        ];
    }

    /**
     * Wire key for a page, e.g. LandingEsek becomes landing.esek.
     */
    public static function seoKey(PageKey $page): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '.$0', $page->name));
    }

    /**
     * One SEO row for every registry page key. Rows with no stored SEO come back blank.
     *
     * @return list<array<string, mixed>>
     */
    public function seoPages(): array
    {
        $rows = [];
        foreach (PageKey::cases() as $page) {
            if ($page !== PageKey::Unspecified) {
                $rows[] = $this->getSeoPage(self::seoKey($page));
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSeoPage(string $key): array
    {
        $row = $this->backofficeCall('SeoService', 'GetPage', ['key' => $key]);

        return array_merge(
            array_fill_keys([
                'title',
                'description',
                'keywords',
                'canonical',
                'robots',
                'og_title',
                'og_description',
                'og_image',
                'twitter_card',
                'og_type',
                'og_image_alt',
                'schema_type',
            ], ''),
            ['faq' => []],
            $row,
            ['key' => $key, 'version' => (int) ($row['version'] ?? 1), 'faq' => is_array($row['faq'] ?? null) ? $row['faq'] : []],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertSeoPage(array $payload): array
    {
        return $this->backofficeCall('SeoService', 'UpsertPage', $payload);
    }

    /**
     * Rows for one staff resource.
     *
     * @return list<array{id: string, name: string}>
     */
    public function listResource(string $name): array
    {
        $rpc = match (true) {
            str_contains($name, 'Cities') => 'ListCities',
            str_contains($name, 'PublishedAds') => 'ListPublishedAds',
            default => 'ListUsers',
        };
        $result = $this->backofficeCall('CatalogService', $rpc, []);

        return $result['items'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    public function listFaqs(array $payload = []): array
    {
        $result = $this->marketingCall('ListFaqs', $payload);

        return $result['items'] ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findFaq(string $id): ?array
    {
        foreach ($this->listFaqs() as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertFaq(array $payload): array
    {
        return $this->marketingCall('UpsertFaq', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function deleteFaq(array $payload): array
    {
        return $this->marketingCall('DeleteFaq', $payload);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRecommendations(): array
    {
        $result = $this->marketingCall('ListRecommendations', []);

        return $result['items'] ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRecommendation(string $id): ?array
    {
        foreach ($this->listRecommendations() as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertRecommendation(array $payload): array
    {
        return $this->marketingCall('UpsertRecommendation', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function deleteRecommendation(array $payload): array
    {
        return $this->marketingCall('DeleteRecommendation', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function getHomeSettings(): array
    {
        return $this->marketingCall('GetHomeSettings', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertHomeSettings(array $payload): array
    {
        return $this->marketingCall('UpsertHomeSettings', $payload);
    }

    /**
     * One page of content pages (StaffContentService.List) in paginator shape.
     *
     * @return array{data: list<array<string, mixed>>, total: int, per_page: int, current_page: int, last_page: int}
     */
    public function contentPages(int $page, int $perPage, ?string $search = null, ?string $status = null): array
    {
        $result = $this->staffContent('List', array_filter([
            'page' => $page,
            'records_per_page' => $perPage,
            'search' => (string) $search,
            'status' => (string) $status,
        ], static fn (mixed $value): bool => $value !== ''));

        return [
            'data' => array_values($result['data'] ?? []),
            'total' => (int) ($result['total'] ?? 0),
            'per_page' => (int) ($result['per_page'] ?? $perPage),
            'current_page' => (int) ($result['current_page'] ?? $page),
            'last_page' => (int) ($result['last_page'] ?? 1),
        ];
    }

    /**
     * One content page with its draft, or null when it does not exist.
     *
     * @return array<string, mixed>|null
     */
    public function findContentPage(string $id): ?array
    {
        try {
            return $this->staffContent('Get', ['id' => $id]);
        } catch (NotFound) {
            return null;
        } catch (ProviderFailed $e) {
            // The domain worker flattens errors to "Class: message" strings.
            if (str_contains($e->getMessage(), 'NotFound')) {
                return null;
            }

            throw $e;
        }
    }

    /**
     * Revisions of one page, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function contentRevisions(string $id): array
    {
        return array_values($this->staffContent('ListRevisions', ['id' => $id])['items'] ?? []);
    }

    /**
     * Mint a draft token: `view` lasts 30 minutes, `edit` 2 hours and lets the platform save.
     *
     * @param  'view'|'edit'  $mode
     * @return array{token: string, expires_at: string}
     */
    public function mintContentPreviewToken(string $id, string $mode = 'view'): array
    {
        $result = $this->staffContent('MintPreviewToken', ['id' => $id, 'mode' => $mode]);

        return ['token' => (string) ($result['token'] ?? ''), 'expires_at' => (string) ($result['expires_at'] ?? '')];
    }

    /**
     * One StaffContentService RPC. Writes go through ContentWriteGateway so the cache is purged.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function staffContent(string $rpc, array $payload): array
    {
        return $this->backofficeCall('StaffContentService', $rpc, $payload);
    }

    /**
     * One StaffResourceService RPC (List, Get, Save, Delete).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function staffResource(string $rpc, array $payload): array
    {
        return $this->backofficeCall('StaffResourceService', $rpc, $payload);
    }

    /**
     * One StaffMarketplaceService RPC (settings, pricing simulator, ad moderation, export downloads).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function staffMarketplace(string $rpc, array $payload = []): array
    {
        return $this->backofficeCall('StaffMarketplaceService', $rpc, $payload);
    }

    /**
     * One StaffPaymentsService RPC (AdjustCredits, ImportCouponRecipients, OpenPaymentLink).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function staffPayments(string $rpc, array $payload): array
    {
        return $this->backofficeCall('StaffPaymentsService', $rpc, $payload);
    }

    /**
     * One StaffModerationService RPC (Suspend, Release, Ban, SendPasswordReset, SetRole).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function staffModeration(string $rpc, array $payload): array
    {
        return $this->backofficeCall('StaffModerationService', $rpc, $payload);
    }

    /**
     * One StaffSystemService RPC (ResolveVehicleDuplicate, GetSettings, UpsertSettings).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function staffSystem(string $rpc, array $payload): array
    {
        return $this->backofficeCall('StaffSystemService', $rpc, $payload);
    }

    /**
     * Stored values of one settings group.
     *
     * @return array<string, mixed>
     */
    public function settings(string $group): array
    {
        return (array) ($this->staffSystem('GetSettings', ['group' => $group])['values'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function marketingCall(string $rpc, array $payload): array
    {
        return $this->backofficeCall('MarketingService', $rpc, $payload);
    }

    /**
     * BACKOFFICE RPC with the logged-in staff actor on the wire.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function backofficeCall(string $service, string $rpc, array $payload): array
    {
        $actor = $this->actor();

        return $this->client->call(
            $service,
            $rpc,
            'BACKOFFICE',
            fn (): array => $this->domain()->call($service, $rpc, 'BACKOFFICE', $payload, $actor),
        );
    }

    /**
     * @return array{user_id: string, roles: list<string>}|null
     */
    private function actor(): ?array
    {
        try {
            $user = Auth::user();
        } catch (\Throwable) {
            // Unit tests that fake DomainClient may not boot the auth container.
            return null;
        }

        if (! $user instanceof StaffUser) {
            return null;
        }

        return (new StaffActor($user->id, $user->roles))->toArray();
    }

    /**
     * The shared domain client. Built lazily so tests can pass a fake.
     */
    private function domain(): DomainClient
    {
        return $this->domain ?? new DomainClient((string) (getenv('DOMAIN_GRPC_ADDR') ?: 'domain:9001'));
    }
}
