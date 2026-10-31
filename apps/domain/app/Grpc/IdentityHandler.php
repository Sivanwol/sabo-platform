<?php

namespace App\Grpc;

use App\Domain\Auth\StaffLoginMfaService;
use App\Enums\AdvertiserType;
use App\Enums\VehicleType;
use App\Models\AdvertiserProfile;
use App\Models\City;
use App\Models\CourierProfile;
use App\Models\SmsDeliveryEvent;
use App\Models\StaffTrustedDevice;
use App\Models\User;
use App\Models\UserSession;
use App\Support\CurrentStaffActor;
use App\Support\IsraeliPhone;
use App\Support\SmsTemplateRenderer;
use App\Support\StaffRoleHierarchy;
use App\Support\UserModerationManager;
use App\Support\UserProfileConsistency;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\ProcessLog;
use Spatie\Permission\Models\Role;
use stdClass;

/**
 * Identity RPCs. Registration stays on platform-api callers; staff login is backoffice-only.
 * Domain never sends mail/SMS — requestors deliver OTP / reset links via platform-api.
 */
final class IdentityHandler
{
    /** @var list<string> */
    private const STAFF_ROLES = ['super_admin', 'admin', 'operator'];

    private const OtpCooldownSeconds = 60;

    private const SessionDays = 7;

    public function __construct(
        private readonly ProcessLog $log = new ProcessLog,
        private readonly ?StaffLoginMfaService $mfa = null,
        private readonly SmsTemplateRenderer $templates = new SmsTemplateRenderer,
        private readonly UserModerationManager $moderation = new UserModerationManager(new StaffRoleHierarchy),
        private readonly StaffRoleHierarchy $hierarchy = new StaffRoleHierarchy,
    ) {}

    /**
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
     * @return array{cooldown_seconds: int, email: string, name: string, code: string, expires_minutes: int}
     */
    public function sendStaffLoginCode(array $payload): array
    {
        $user = $this->staffUserById((string) ($payload['user_id'] ?? ''));

        return $this->mfa()->issueCode($user);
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

    /**
     * @param  array<string, mixed>  $payload
     * @return array{found: bool, email: string, name: string, token: string}
     */
    public function requestPasswordReset(array $payload): array
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['found' => false, 'email' => '', 'name' => '', 'token' => ''];
        }

        $user = User::query()->where('email', $email)->first();
        if ($user === null || ! $user->canAuthenticate() || $this->staffRoles($user) === []) {
            return ['found' => false, 'email' => '', 'name' => '', 'token' => ''];
        }

        $token = Password::broker()->createToken($user);

        return [
            'found' => true,
            'email' => (string) $user->email,
            'name' => (string) ($user->name ?: $user->email),
            'token' => $token,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{}
     */
    public function confirmPasswordReset(array $payload): array
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $token = (string) ($payload['token'] ?? '');
        $password = (string) ($payload['password'] ?? '');
        $confirmation = (string) ($payload['password_confirmation'] ?? '');

        if ($email === '' || $token === '' || $password === '') {
            throw new ValidationFailed('email, token and password are required');
        }
        if ($password !== $confirmation) {
            throw new ValidationFailed('password confirmation mismatch');
        }
        if (strlen($password) < 8) {
            throw new ValidationFailed('password too short');
        }

        $status = Password::broker()->reset(
            [
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $confirmation,
                'token' => $token,
            ],
            function (User $user, string $password): void {
                if ($this->staffRoles($user) === []) {
                    throw new Forbidden;
                }
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                    'status' => $user->status === 'pending' ? 'active' : $user->status,
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new Forbidden;
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{}
     */
    public function changePassword(array $payload): array
    {
        $actor = CurrentStaffActor::require();
        $user = User::query()->find($actor->userId);
        if ($user === null || $this->staffRoles($user) === []) {
            throw new Forbidden;
        }

        $current = (string) ($payload['current_password'] ?? '');
        $password = (string) ($payload['password'] ?? '');
        $confirmation = (string) ($payload['password_confirmation'] ?? '');

        if ($current === '' || $password === '') {
            throw new ValidationFailed('current_password and password are required');
        }
        if (! Hash::check($current, (string) $user->password)) {
            throw new Forbidden;
        }
        if ($password !== $confirmation) {
            throw new ValidationFailed('password confirmation mismatch');
        }
        if (strlen($password) < 8) {
            throw new ValidationFailed('password too short');
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        return [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{user_id: string, onboarding_expires_at: string}
     */
    public function saveRegistrationDraft(array $payload): array
    {
        $firstName = trim((string) ($payload['first_name'] ?? ''));
        $lastName = trim((string) ($payload['last_name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $rawPhone = trim((string) ($payload['phone'] ?? ''));
        $phone = $rawPhone === '' ? null : IsraeliPhone::normalize($rawPhone);
        $source = trim((string) ($payload['registration_source'] ?? ''));
        $gender = trim((string) ($payload['gender'] ?? ''));
        $address = trim((string) ($payload['address_line'] ?? ''));
        $birthDate = trim((string) ($payload['birth_date'] ?? ''));
        $termsAccepted = (bool) ($payload['terms_accepted'] ?? false);
        $marketingOptIn = (bool) ($payload['marketing_opt_in'] ?? false);

        if ($phone === null && $email === '') {
            throw new ValidationFailed('phone or email is required');
        }
        if ($phone !== null && ! IsraeliPhone::isValidMobile($phone)) {
            throw new ValidationFailed('phone is invalid');
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationFailed('email is required');
        }
        if ($gender !== '' && ! in_array($gender, ['male', 'female', 'other'], true)) {
            throw new ValidationFailed('gender is invalid');
        }
        if ($birthDate !== '' && rescue(fn () => Carbon::parse($birthDate), report: false) === null) {
            throw new ValidationFailed('birth_date is invalid');
        }

        $user = null;
        if ($phone !== null) {
            $user = User::query()->where('phone', $phone)->first();
        }
        if ($user === null) {
            $user = User::query()->where('email', $email)->first();
        }

        if ($user !== null && $user->status !== 'pending') {
            throw new ValidationFailed('account already exists');
        }

        if ($user === null) {
            $emailTaken = User::query()->where('email', $email)->exists();
            if ($emailTaken) {
                throw new ValidationFailed('email already in use');
            }
            if ($phone !== null && User::query()->where('phone', $phone)->exists()) {
                throw new ValidationFailed('phone already in use');
            }

            $user = new User([
                'email' => $email,
                'status' => 'pending',
            ]);
        } else {
            if ($user->email !== $email && User::query()->where('email', $email)->where('id', '!=', $user->id)->exists()) {
                throw new ValidationFailed('email already in use');
            }
            if ($phone !== null && User::query()->where('phone', $phone)->where('id', '!=', $user->id)->exists()) {
                throw new ValidationFailed('phone already in use');
            }
        }

        $expiresAt = now()->addDays(self::SessionDays);
        $user->forceFill([
            'first_name' => $firstName !== '' ? $firstName : $user->first_name,
            'last_name' => $lastName !== '' ? $lastName : $user->last_name,
            'name' => trim(($firstName !== '' ? $firstName : (string) $user->first_name).' '.($lastName !== '' ? $lastName : (string) $user->last_name)),
            'email' => $email,
            'phone' => $phone ?? $user->phone,
            'birth_date' => $birthDate !== '' ? $birthDate : $user->birth_date,
            'gender' => $gender !== '' ? $gender : $user->gender,
            'address_line' => $address !== '' ? $address : $user->address_line,
            'marketing_opt_in' => $marketingOptIn,
            'registration_source' => $source !== '' ? $source : $user->registration_source,
            'status' => 'pending',
            'onboarding_expires_at' => $expiresAt,
        ]);
        if ($termsAccepted) {
            $user->terms_accepted_at = now();
        }
        $user->save();

        return [
            'user_id' => (string) $user->id,
            'onboarding_expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{cooldown_seconds: int, phone: string, email: string, first_name: string, code: string, sms_body: string, expires_minutes: int, channel: string}
     */
    public function sendRegistrationCode(array $payload): array
    {
        $phone = IsraeliPhone::normalize(trim((string) ($payload['phone'] ?? '')));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));

        $user = $this->findDraftUser($phone, $email);
        $key = $phone ?? $email;
        $channel = $phone !== null ? 'sms' : 'email';

        return $this->issueCustomerOtp($user, $key, $channel);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{session_token: string, expires_at: string, user: array<string, mixed>}
     */
    public function verifyRegistrationCode(array $payload): array
    {
        [$user, $key, $channel] = $this->resolveOtpTarget($payload, registration: true);
        $this->verifyCustomerOtp($key, trim((string) ($payload['code'] ?? '')));

        $user->forceFill([
            'phone_verified_at' => $channel === 'sms' ? now() : $user->phone_verified_at,
            'email_verified_at' => $channel === 'email' ? now() : $user->email_verified_at,
        ])->save();

        return $this->openSession($user);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{session_token: string, expires_at: string, user: array<string, mixed>}
     */
    public function selectRegistrationRole(array $payload): array
    {
        $session = $this->requireSession((string) ($payload['session_token'] ?? ''));
        $user = $session->user ?? throw new Forbidden;
        $role = trim((string) ($payload['role'] ?? ''));

        if (! in_array($role, ['shaliach', 'business', 'private_person'], true)) {
            throw new ValidationFailed('role is invalid');
        }

        DB::transaction(function () use ($user, $role): void {
            match ($role) {
                'shaliach' => $this->applyShaliachRole($user),
                'business' => $this->applyAdvertiserRole($user, AdvertiserType::Business, unlimited: false),
                'private_person' => $this->applyAdvertiserRole($user, AdvertiserType::PrivatePerson, unlimited: true),
                default => throw new ValidationFailed('role is invalid'),
            };

            $user->forceFill([
                'status' => 'active',
                'onboarding_completed_at' => now(),
            ])->save();
        });

        return [
            'session_token' => (string) ($payload['session_token'] ?? ''),
            'expires_at' => $session->expires_at?->toIso8601String() ?? '',
            'user' => $this->customerUser($user->fresh() ?? $user),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{cooldown_seconds: int, phone: string, email: string, first_name: string, code: string, sms_body: string, expires_minutes: int, channel: string}
     */
    public function sendCustomerLoginCode(array $payload): array
    {
        $identifier = trim((string) ($payload['identifier'] ?? ''));
        if ($identifier === '') {
            throw new ValidationFailed('identifier is required');
        }

        [$user, $key, $channel] = $this->resolveLoginIdentifier($identifier);
        if (! $user->canAuthenticate()) {
            throw new Forbidden;
        }

        return $this->issueCustomerOtp($user, $key, $channel);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{session_token: string, expires_at: string, user: array<string, mixed>}
     */
    public function verifyCustomerLoginCode(array $payload): array
    {
        [$user, $key, $channel] = $this->resolveOtpTarget($payload, registration: false);
        if (! $user->canAuthenticate()) {
            throw new Forbidden;
        }

        $this->verifyCustomerOtp($key, trim((string) ($payload['code'] ?? '')));

        $user->forceFill([
            'phone_verified_at' => $channel === 'sms' ? now() : $user->phone_verified_at,
            'email_verified_at' => $channel === 'email' ? now() : $user->email_verified_at,
        ])->save();

        return $this->openSession($user);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{session_token: string, expires_at: string, user: array<string, mixed>, impersonation?: array<string, mixed>}
     */
    public function getCustomerSession(array $payload): array
    {
        $session = $this->requireSession((string) ($payload['session_token'] ?? ''));
        $user = $session->user ?? throw new Forbidden;
        if (! $user->canAuthenticate()) {
            throw new Forbidden;
        }

        $result = [
            'session_token' => '',
            'expires_at' => $session->expires_at?->toIso8601String() ?? '',
            'user' => $this->customerUser($user),
        ];

        if ($session->impersonator_user_id) {
            $impersonator = $session->impersonator ?? User::query()->find($session->impersonator_user_id);
            if ($impersonator instanceof User) {
                $result['impersonation'] = $this->impersonationInfo($session, $impersonator, $user);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{}
     */
    public function logoutCustomerSession(array $payload): array
    {
        $session = $this->requireSession((string) ($payload['session_token'] ?? ''));
        $session->forceFill(['revoked_at' => now()])->save();

        return [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{}
     */
    public function recordSmsDelivery(array $payload): array
    {
        $phone = trim((string) ($payload['phone'] ?? ''));
        $normalized = IsraeliPhone::normalize($phone) ?? $phone;
        $status = trim((string) ($payload['status'] ?? 'sent'));
        $templateKey = trim((string) ($payload['template_key'] ?? 'generic'));

        if ($normalized === '') {
            throw new ValidationFailed('phone is required');
        }

        SmsDeliveryEvent::query()->create([
            'purpose' => $templateKey !== '' ? Str::limit($templateKey, 50, '') : 'generic',
            'provider' => trim((string) ($payload['provider'] ?? '')) ?: null,
            'recipient' => $normalized,
            'status' => $status !== '' ? $status : 'sent',
            'provider_message_id' => trim((string) ($payload['provider_message_id'] ?? '')) ?: null,
            'error_message' => trim((string) ($payload['error'] ?? '')) ?: null,
            'context' => ['template_key' => $templateKey],
            'sent_at' => in_array($status, ['sent', 'mirrored'], true) ? now() : null,
            'failed_at' => $status === 'failed' ? now() : null,
        ]);

        return [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: string, return_url: string}
     */
    public function stopCustomerImpersonation(array $payload): array
    {
        $session = $this->requireSession((string) ($payload['session_token'] ?? ''));
        if ($session->impersonator_user_id === null) {
            throw new ValidationFailed('session is not an impersonation session');
        }

        $impersonator = $session->impersonator ?? User::query()->find($session->impersonator_user_id);
        $target = $session->user;
        if (! $impersonator instanceof User || ! $target instanceof User) {
            throw new NotFound;
        }

        $returnUrl = (string) ($session->return_url ?: $this->defaultReturnUrl());
        $session->forceFill(['revoked_at' => now()])->save();

        activity()
            ->causedBy($impersonator)
            ->performedOn($target)
            ->withProperties(['impersonated_user_id' => $target->id])
            ->log('user_impersonation_stopped');

        $this->moderation->record(
            actor: $impersonator,
            target: $target,
            action: 'impersonation_stopped',
            statusFrom: $target->status,
            statusTo: $target->status,
        );

        return ['status' => '', 'return_url' => $returnUrl];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: string, return_url: string}
     */
    public function suspendImpersonatedUser(array $payload): array
    {
        $session = $this->requireSession((string) ($payload['session_token'] ?? ''));
        if ($session->impersonator_user_id === null) {
            throw new ValidationFailed('session is not an impersonation session');
        }

        $impersonator = $session->impersonator ?? User::query()->find($session->impersonator_user_id);
        $target = $session->user;
        if (! $impersonator instanceof User || ! $target instanceof User) {
            throw new NotFound;
        }

        if (! $this->hierarchy->canMutate($impersonator, $target)) {
            throw new Forbidden;
        }

        $reason = trim((string) ($payload['reason'] ?? ''));
        $category = trim((string) ($payload['reason_category'] ?? ''));
        if ($reason === '') {
            throw new ValidationFailed('reason is required');
        }
        if (! in_array($category, ['behavior', 'ads', 'security', 'other'], true)) {
            throw new ValidationFailed('reason_category is invalid');
        }

        $returnUrl = (string) ($session->return_url ?: $this->defaultReturnUrl());
        $this->moderation->suspend($impersonator, $target, $reason, $category);

        UserSession::query()
            ->where('user_id', $target->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        return ['status' => 'suspended', 'return_url' => $returnUrl];
    }

    private function mfa(): StaffLoginMfaService
    {
        return $this->mfa ?? new StaffLoginMfaService;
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

    private function findDraftUser(?string $phone, string $email): User
    {
        $user = null;
        if ($phone !== null) {
            if (! IsraeliPhone::isValidMobile($phone)) {
                throw new ValidationFailed('phone is invalid');
            }
            $user = User::query()->where('phone', $phone)->first();
        }
        if ($user === null && $email !== '') {
            $user = User::query()->where('email', $email)->first();
        }
        if ($user === null || $user->status !== 'pending') {
            throw new NotFound;
        }

        return $user;
    }

    /**
     * @return array{0: User, 1: string, 2: string}
     */
    private function resolveLoginIdentifier(string $identifier): array
    {
        if (str_contains($identifier, '@')) {
            $email = strtolower($identifier);
            $user = User::query()->where('email', $email)->first() ?? throw new NotFound;

            return [$user, $email, 'email'];
        }

        $phone = IsraeliPhone::normalize($identifier);
        if ($phone === null || ! IsraeliPhone::isValidMobile($phone)) {
            throw new ValidationFailed('identifier is invalid');
        }
        $user = User::query()->where('phone', $phone)->first() ?? throw new NotFound;

        return [$user, $phone, 'sms'];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: User, 1: string, 2: string}
     */
    private function resolveOtpTarget(array $payload, bool $registration): array
    {
        $identifier = trim((string) ($payload['identifier'] ?? ''));
        if ($identifier === '') {
            throw new ValidationFailed('identifier is required');
        }

        if ($registration) {
            if (str_contains($identifier, '@')) {
                $email = strtolower($identifier);
                $user = $this->findDraftUser(null, $email);

                return [$user, $email, 'email'];
            }
            $phone = IsraeliPhone::normalize($identifier);
            $user = $this->findDraftUser($phone, '');

            return [$user, (string) $phone, 'sms'];
        }

        return $this->resolveLoginIdentifier($identifier);
    }

    /**
     * @return array{cooldown_seconds: int, phone: string, email: string, first_name: string, code: string, sms_body: string, expires_minutes: int, channel: string}
     */
    private function issueCustomerOtp(User $user, string $key, string $channel): array
    {
        $expiresMinutes = (int) config('security.phone_code.expires_minutes', 7);
        $cooldown = $this->secondsUntilResend($key);

        $base = [
            'cooldown_seconds' => $cooldown > 0 ? $cooldown : self::OtpCooldownSeconds,
            'phone' => $channel === 'sms' ? $key : (string) ($user->phone ?? ''),
            'email' => (string) ($user->email ?? ''),
            'first_name' => (string) ($user->first_name ?: $user->name),
            'expires_minutes' => $expiresMinutes,
            'channel' => $channel,
        ];

        if ($cooldown > 0) {
            return $base + ['code' => '', 'sms_body' => ''];
        }

        $code = (string) random_int(10000, 99999);

        DB::table('phone_verification_codes')
            ->where('phone', $key)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->update([
                'expires_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('phone_verification_codes')->insert([
            'phone' => $key,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'ip' => null,
            'sent_at' => now(),
            'expires_at' => now()->addMinutes($expiresMinutes),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $smsBody = $this->templates->renderRegistrationCode([
            'code' => $code,
            'first_name' => $base['first_name'],
            'expires_minutes' => $expiresMinutes,
        ]);

        return $base + ['code' => $code, 'sms_body' => $smsBody];
    }

    private function verifyCustomerOtp(string $key, string $code): void
    {
        if ($code === '' || ! preg_match('/^\d{5}$/', $code)) {
            throw new ValidationFailed('code is required');
        }

        $limiterKey = 'customer-otp:'.hash_hmac('sha256', $key, (string) config('app.key'));
        $maxAttempts = (int) config('security.phone_code.max_attempts', 8);
        if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
            throw new Forbidden;
        }

        $record = $this->latestPendingCode($key);
        if ($record === null || Carbon::parse($record->expires_at)->isPast()) {
            throw new Forbidden;
        }

        if (! Hash::check($code, (string) $record->code_hash)) {
            RateLimiter::hit($limiterKey, ((int) config('security.phone_code.lock_minutes', 60)) * 60);
            DB::table('phone_verification_codes')
                ->where('phone', $key)
                ->whereNull('verified_at')
                ->increment('attempts');
            throw new Forbidden;
        }

        RateLimiter::clear($limiterKey);
        DB::table('phone_verification_codes')
            ->where('id', $record->id)
            ->update([
                'verified_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function secondsUntilResend(string $key): int
    {
        $record = $this->latestPendingCode($key);
        if ($record === null) {
            return 0;
        }

        $availableAt = Carbon::parse($record->sent_at)->addSeconds(self::OtpCooldownSeconds);

        return max(0, (int) now()->diffInSeconds($availableAt, false));
    }

    private function latestPendingCode(string $key): ?stdClass
    {
        return DB::table('phone_verification_codes')
            ->where('phone', $key)
            ->whereNull('verified_at')
            ->latest('sent_at')
            ->first();
    }

    /**
     * @return array{session_token: string, expires_at: string, user: array<string, mixed>}
     */
    private function openSession(User $user, ?User $impersonator = null, ?string $returnUrl = null, ?Carbon $expiresAt = null): array
    {
        $token = Str::random(64);
        $expires = $expiresAt ?? now()->addDays(self::SessionDays);

        UserSession::query()->create([
            'user_id' => $user->id,
            'session_id' => hash('sha256', $token),
            'impersonator_user_id' => $impersonator?->id,
            'return_url' => $returnUrl,
            'last_activity_at' => now(),
            'expires_at' => $expires,
        ]);

        $result = [
            'session_token' => $token,
            'expires_at' => $expires->toIso8601String(),
            'user' => $this->customerUser($user),
        ];

        if ($impersonator instanceof User) {
            $session = UserSession::query()->where('session_id', hash('sha256', $token))->first();
            if ($session instanceof UserSession) {
                $result['impersonation'] = $this->impersonationInfo($session, $impersonator, $user);
            }
        }

        return $result;
    }

    private function requireSession(string $token): UserSession
    {
        if ($token === '') {
            throw new ValidationFailed('session_token is required');
        }

        $session = UserSession::query()
            ->with(['user', 'impersonator'])
            ->where('session_id', hash('sha256', $token))
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (! $session instanceof UserSession) {
            throw new Forbidden;
        }

        $session->forceFill(['last_activity_at' => now()])->save();

        return $session;
    }

    /**
     * @return array<string, mixed>
     */
    private function customerUser(User $user): array
    {
        return [
            'id' => (string) $user->id,
            'public_number' => (string) ($user->public_number ?? ''),
            'name' => (string) ($user->name ?? ''),
            'first_name' => (string) ($user->first_name ?? ''),
            'last_name' => (string) ($user->last_name ?? ''),
            'email' => (string) ($user->email ?? ''),
            'phone' => (string) ($user->phone ?? ''),
            'user_type' => (string) ($user->user_type ?? ''),
            'account_type' => (string) ($user->account_type ?? ''),
            'unlimited_access' => (bool) $user->unlimited_access,
            'status' => (string) ($user->status ?? ''),
            'birth_date' => $user->birth_date?->format('Y-m-d') ?? '',
            'gender' => (string) ($user->gender ?? ''),
            'address_line' => (string) ($user->address_line ?? ''),
            'created_at' => $user->created_at?->toIso8601String() ?? '',
        ];
    }

    /**
     * @return array{active: bool, impersonator: array{id: string, name: string, email: string}, impersonated: array<string, mixed>, started_at: string, return_url: string}
     */
    private function impersonationInfo(UserSession $session, User $impersonator, User $impersonated): array
    {
        return [
            'active' => true,
            'impersonator' => [
                'id' => (string) $impersonator->id,
                'name' => (string) ($impersonator->name ?: $impersonator->email),
                'email' => (string) $impersonator->email,
            ],
            'impersonated' => $this->customerUser($impersonated),
            'started_at' => $session->created_at?->toIso8601String() ?? now()->toIso8601String(),
            'return_url' => (string) ($session->return_url ?: $this->defaultReturnUrl()),
        ];
    }

    private function applyShaliachRole(User $user): void
    {
        Role::findOrCreate('delivery_user', 'web');
        $user->forceFill([
            'account_type' => 'delivery',
            'user_type' => 'shaliach',
            'unlimited_access' => false,
        ])->save();
        $user->syncRoles(['delivery_user']);

        $cityId = $user->residential_city_id ?? City::query()->value('id');
        if ($cityId === null) {
            throw new ValidationFailed('city is required to create courier profile');
        }

        $profile = CourierProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'city_id' => $cityId,
                'vehicle_type' => VehicleType::BicycleScooter->value,
            ],
        );
        (new UserProfileConsistency)->syncCourierProfile($profile);
    }

    private function applyAdvertiserRole(User $user, AdvertiserType $type, bool $unlimited): void
    {
        Role::findOrCreate('advertiser_user', 'web');
        $user->forceFill([
            'account_type' => 'advertiser',
            'user_type' => $type->value,
            'unlimited_access' => $unlimited,
        ])->save();
        $user->syncRoles(['advertiser_user']);

        $cityId = $user->residential_city_id ?? City::query()->value('id');
        if ($cityId === null) {
            throw new ValidationFailed('city is required to create advertiser profile');
        }

        $profile = AdvertiserProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'city_id' => $cityId,
                'advertiser_type' => $type->value,
                'street' => (string) ($user->address_line ?: $user->residential_street ?: ''),
                'building_number' => (string) ($user->residential_building_number ?: ''),
            ],
        );
        if ($profile->advertiser_type !== $type->value) {
            $profile->forceFill(['advertiser_type' => $type->value])->save();
        }
        (new UserProfileConsistency)->syncAdvertiserProfile($profile);
    }

    private function defaultReturnUrl(): string
    {
        return rtrim((string) env('BACKOFFICE_PUBLIC_URL', 'http://localhost:8001'), '/').'/admin/users';
    }
}
