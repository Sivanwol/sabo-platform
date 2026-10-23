<?php

namespace Sabo\Contracts\Staff;

/**
 * Staff identity on a BACKOFFICE gRPC call.
 */
final class StaffActor
{
    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public readonly string $userId,
        public readonly array $roles,
    ) {}

    /**
     * @param  array{user_id?: mixed, roles?: mixed}|null  $row
     */
    public static function tryFrom(mixed $row): ?self
    {
        if (! is_array($row)) {
            return null;
        }

        $userId = trim((string) ($row['user_id'] ?? ''));
        if ($userId === '') {
            return null;
        }

        $roles = array_values(array_filter(
            array_map('strval', is_array($row['roles'] ?? null) ? $row['roles'] : []),
            static fn (string $role): bool => $role !== '',
        ));

        return new self($userId, $roles);
    }

    /**
     * @return array{user_id: string, roles: list<string>}
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'roles' => $this->roles,
        ];
    }
}
