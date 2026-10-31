<?php

namespace App\Grpc;

use App\Support\StaffAdminMail;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Throwable;

/**
 * System screen writes: user moderation, duplicate reports and settings.
 * Settings that feed public pages purge their cache tags in platform-api afterwards.
 */
final class SystemWriteGateway
{
    /**
     * Cache tags to purge per settings group. Groups not listed purge nothing.
     *
     * @var array<string, list<string>>
     */
    private const SETTINGS_TAGS = [
        'general' => ['seo', 'marketing', 'content'],
    ];

    public function __construct(
        private readonly DomainGateway $domain,
        private readonly PlatformApiGateway $platformApi,
        private readonly ?StaffAdminMail $mail = null,
    ) {}

    /**
     * Suspend, Release, Ban, SendPasswordReset, SetRole or StartImpersonation on one user.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function moderate(string $rpc, string $userId, array $payload = []): array
    {
        $result = $this->domain->staffModeration($rpc, ['user_id' => $userId, ...$payload]);
        if ($rpc === 'SendPasswordReset') {
            $this->mailPasswordReset($result);
        }

        return $result;
    }

    /**
     * Create a user (name, email, role). Domain returns a reset token; we email it.
     *
     * @param  array{name: string, email: string, role: string}  $data
     * @return array<string, mixed>
     */
    public function createUser(array $data): array
    {
        $result = $this->domain->staffModeration('CreateUser', $data);
        $this->mailPasswordReset($result);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function mailPasswordReset(array $result): void
    {
        $token = (string) ($result['reset_token'] ?? '');
        $email = (string) ($result['email'] ?? '');
        if ($token === '' || $email === '') {
            return;
        }

        $ok = ($this->mail ?? new StaffAdminMail($this->platformApi))->sendPasswordReset(
            $email,
            (string) ($result['name'] ?? $email),
            $token,
        );
        if (! $ok) {
            throw new ProviderFailed(__('auth.staff_mail_failed'));
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveVehicleDuplicate(string $id): array
    {
        return $this->domain->staffSystem('ResolveVehicleDuplicate', ['id' => $id]);
    }

    /**
     * Save one settings group and return the stored values.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function saveSettings(string $group, array $values): array
    {
        $result = $this->domain->staffSystem('UpsertSettings', ['group' => $group, 'values' => (object) $values]);
        if (isset(self::SETTINGS_TAGS[$group])) {
            try {
                $this->platformApi->invalidateTags(self::SETTINGS_TAGS[$group]);
            } catch (Throwable) {
                // ponytail: settings already saved; stale cache until TTL. Upgrade: queue the purge.
            }
        }

        return (array) ($result['values'] ?? []);
    }
}
