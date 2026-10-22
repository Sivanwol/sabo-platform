<?php

namespace App\Grpc;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\ProcessLog;

/**
 * Identity RPCs. Registration stays on platform-api callers; staff login is backoffice-only.
 */
final class IdentityHandler
{
    /** @var list<string> */
    private const STAFF_ROLES = ['super_admin', 'admin', 'operator'];

    public function __construct(private readonly ProcessLog $log = new ProcessLog) {}

    /**
     * Verify staff credentials. Same Forbidden for every failure path.
     *
     * @param  array<string, mixed>  $payload
     * @return array{user_id: string, name: string, email: string, roles: list<string>}
     */
    public function authenticateStaff(array $payload): array
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $password = (string) ($payload['password'] ?? '');

        if ($email === '' || $password === '') {
            throw new ValidationFailed('email and password are required');
        }

        $this->log->begin('identity.authenticate_staff', ['email' => $email]);

        $user = User::query()->where('email', $email)->first();
        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            $this->log->end('identity.authenticate_staff', 'forbidden');
            throw new Forbidden;
        }

        if (! $user->canAuthenticate() || ! $user->isStaff()) {
            $this->log->end('identity.authenticate_staff', 'forbidden');
            throw new Forbidden;
        }

        $roles = array_values(array_intersect(
            self::STAFF_ROLES,
            $user->getRoleNames()->map(fn ($role): string => (string) $role)->all(),
        ));
        if ($roles === []) {
            $this->log->end('identity.authenticate_staff', 'forbidden');
            throw new Forbidden;
        }

        $this->log->end('identity.authenticate_staff', 'ok');

        return [
            'user_id' => (string) $user->getKey(),
            'name' => (string) ($user->name ?: $user->email),
            'email' => (string) $user->email,
            'roles' => $roles,
        ];
    }
}
