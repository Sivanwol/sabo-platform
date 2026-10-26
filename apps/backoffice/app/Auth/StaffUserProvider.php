<?php

namespace App\Auth;

use App\Grpc\DomainGateway;
use App\Models\StaffUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Sabo\Contracts\Exceptions\ProviderFailed;

/**
 * Filament auth against domain AuthenticateStaff. Session holds the staff row.
 *
 * Password login with MFA goes through StaffLogin (does not call validateCredentials).
 * validateCredentials remains for non-MFA trusted-device paths that still use the guard.
 */
final class StaffUserProvider implements UserProvider
{
    public const SESSION_KEY = 'staff_auth_user';

    public function __construct(private readonly DomainGateway $domain = new DomainGateway) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        $row = session(self::SESSION_KEY);
        if (! is_array($row) || (string) ($row['user_id'] ?? '') !== (string) $identifier) {
            return null;
        }

        return StaffUser::fromAuthRow($row);
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
        //
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $email = strtolower(trim((string) ($credentials['email'] ?? '')));
        if ($email === '') {
            return null;
        }

        return new StaffUser(id: '', name: '', email: $email, roles: []);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $password = (string) ($credentials['password'] ?? '');
        if ($password === '' || ! $user instanceof StaffUser) {
            return false;
        }

        try {
            $row = $this->domain->authenticateStaff(
                $user->email,
                $password,
                StaffDeviceCookie::read(request()),
            );
        } catch (ProviderFailed) {
            return false;
        }

        // MFA challenge must go through StaffLogin; never open a session when a code is required.
        if ($row['mfa_required'] ?? false) {
            return false;
        }

        $staff = StaffUser::fromAuthRow($row);
        $user->id = $staff->id;
        $user->name = $staff->name;
        $user->email = $staff->email;
        $user->roles = $staff->roles;
        session([self::SESSION_KEY => $staff->toAuthRow()]);

        return true;
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        //
    }
}
