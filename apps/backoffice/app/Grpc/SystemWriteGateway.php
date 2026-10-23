<?php

namespace App\Grpc;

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
    ) {}

    /**
     * Suspend, Release, Ban, SendPasswordReset or SetRole on one user.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function moderate(string $rpc, string $userId, array $payload = []): array
    {
        return $this->domain->staffModeration($rpc, ['user_id' => $userId, ...$payload]);
    }

    /**
     * Create a user (name, email, role). Domain queues the password-reset mail.
     *
     * @param  array{name: string, email: string, role: string}  $data
     * @return array<string, mixed>
     */
    public function createUser(array $data): array
    {
        return $this->domain->staffModeration('CreateUser', $data);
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
            $this->platformApi->invalidateTags(self::SETTINGS_TAGS[$group]);
        }

        return (array) ($result['values'] ?? []);
    }
}
