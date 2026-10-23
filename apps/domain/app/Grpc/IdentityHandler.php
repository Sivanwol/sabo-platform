<?php

namespace App\Grpc;

use App\Domain\Auth\StaffLoginMfaService;
use App\Domain\Mail\LaravelOutboundMailService;
use App\Models\StaffTrustedDevice;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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

    public function __construct(
        private readonly ProcessLog $log = new ProcessLog,
        private readonly ?StaffLoginMfaService $mfa = null,
    ) {}

    /**
     * Verify staff credentials. Same Forbidden for every failure path.
     *
     * @param  array<string, mixed>  $payload
     * @return array{user_id: string, name: string, email: string, roles: list<string>, mfa_required: bool}
     */
    public function authenticateStaff(array $payload): array
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $password = (string) ($payload['password'] ?? '');
        $deviceKey = trim((string) ($payload['device_key'] ?? ''));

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

        $roles = $this->staffRoles($user);
        if ($roles === []) {
            $this->log->end('identity.authenticate_staff', 'forbidden');
            throw new Forbidden;
        }

        // ponytail: MFA flag exists; Filament challenge uses Send/VerifyStaffLoginCode when true.
        $mfaEnabled = (bool) config('security.staff.email_mfa_enabled', false);
        $mfaRequired = $mfaEnabled && ! $this->deviceIsTrusted($user, $deviceKey);
        $this->log->end('identity.authenticate_staff', 'ok');

        return [
            'user_id' => (string) $user->getKey(),
            'name' => (string) ($user->name ?: $user->email),
            'email' => (string) $user->email,
            'roles' => $roles,
            'mfa_required' => $mfaRequired,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{cooldown_seconds: int}
     */
    public function sendStaffLoginCode(array $payload): array
    {
        $user = $this->staffUserById((string) ($payload['user_id'] ?? ''));
        $this->mfa()->sendCode($user);

        return ['cooldown_seconds' => $this->mfa()->secondsUntilResend($user)];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{user_id: string, name: string, email: string, roles: list<string>, mfa_required: bool}
     */
    public function verifyStaffLoginCode(array $payload): array
    {
        $user = $this->staffUserById((string) ($payload['user_id'] ?? ''));
        $code = trim((string) ($payload['code'] ?? ''));
        if ($code === '') {
            throw new ValidationFailed('code is required');
        }

        if (! $this->mfa()->verify($user, $code)) {
            throw new Forbidden;
        }

        $deviceKey = trim((string) ($payload['device_key'] ?? ''));
        if ($deviceKey !== '') {
            $this->trustDevice($user, $deviceKey);
        }

        return [
            'user_id' => (string) $user->getKey(),
            'name' => (string) ($user->name ?: $user->email),
            'email' => (string) $user->email,
            'roles' => $this->staffRoles($user),
            'mfa_required' => false,
        ];
    }

    private function mfa(): StaffLoginMfaService
    {
        return $this->mfa ?? new StaffLoginMfaService(app(LaravelOutboundMailService::class));
    }

    private function staffUserById(string $userId): User
    {
        if ($userId === '') {
            throw new ValidationFailed('user_id is required');
        }

        $user = User::query()->find($userId);
        if ($user === null || ! $user->canAuthenticate() || ! $user->isStaff() || $this->staffRoles($user) === []) {
            throw new Forbidden;
        }

        return $user;
    }

    /**
     * @return list<string>
     */
    private function staffRoles(User $user): array
    {
        return array_values(array_intersect(
            self::STAFF_ROLES,
            $user->getRoleNames()->map(fn ($role): string => (string) $role)->all(),
        ));
    }

    private function deviceIsTrusted(User $user, string $deviceKey): bool
    {
        if ($deviceKey === '') {
            return false;
        }

        return StaffTrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('token_hash', hash('sha256', $deviceKey))
            ->where('expires_at', '>', now())
            ->exists();
    }

    private function trustDevice(User $user, string $deviceKey): void
    {
        $days = (int) config('security.staff.trusted_device_days', 7);
        StaffTrustedDevice::query()->create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $deviceKey),
            'ip' => null,
            'user_agent' => Str::limit('grpc', 1000, ''),
            'expires_at' => now()->addDays($days),
            'last_used_at' => now(),
        ]);
    }
}
