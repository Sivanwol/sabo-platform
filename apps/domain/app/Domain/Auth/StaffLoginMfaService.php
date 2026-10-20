<?php

namespace App\Domain\Auth;

use App\Domain\Mail\Contracts\OutboundMailService;
use App\Models\User;
use App\Support\EmailAddressMasker;
use App\Support\OperationalLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

class StaffLoginMfaService
{
    public const Channel = 'staff_login';

    public const CooldownSeconds = 60;

    public const ExpiresMinutes = 10;

    public function __construct(
        private readonly OutboundMailService $mail,
    ) {}

    public function sendCode(User $user): void
    {
        if ($this->secondsUntilResend($user) > 0) {
            return;
        }

        $code = $this->generateCode();

        DB::table('onboarding_verification_codes')
            ->where('user_id', $user->id)
            ->where('channel', self::Channel)
            ->where('target', $this->targetFor($user))
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->update([
                'expires_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('onboarding_verification_codes')->insert([
            'user_id' => $user->id,
            'channel' => self::Channel,
            'target' => $this->targetFor($user),
            'code_hash' => Hash::make($code),
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(self::ExpiresMinutes),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->mail->sendTemplate('auth.staff_login', $user->email, [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'code' => $code,
            'expires_minutes' => self::ExpiresMinutes,
        ]);

        OperationalLog::info('staff_login_code_sent', [
            'code_expires_minutes' => self::ExpiresMinutes,
        ], $user);
    }

    public function verify(User $user, string $code): bool
    {
        $limiterKey = $this->lockoutKey($user);
        $maxAttempts = (int) config('security.staff_login.max_attempts');

        if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
            $this->throwLockedException($limiterKey);
        }

        $record = $this->latestPendingCode($user);

        if ($record === null || Carbon::parse($record->expires_at)->isPast()) {
            return false;
        }

        if (! Hash::check($code, (string) $record->code_hash)) {
            $this->registerFailedAttempt($user, $limiterKey, $maxAttempts);

            return false;
        }

        RateLimiter::clear($limiterKey);

        DB::table('onboarding_verification_codes')
            ->where('id', $record->id)
            ->update([
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

        return true;
    }

    public function secondsUntilResend(User $user): int
    {
        $record = $this->latestPendingCode($user);

        if ($record === null) {
            return 0;
        }

        $availableAt = Carbon::parse($record->sent_at)->addSeconds(self::CooldownSeconds);

        return max(0, (int) now()->diffInSeconds($availableAt, false));
    }

    public function latestPendingCode(User $user): ?stdClass
    {
        return DB::table('onboarding_verification_codes')
            ->where('user_id', $user->id)
            ->where('channel', self::Channel)
            ->where('target', $this->targetFor($user))
            ->whereNull('verified_at')
            ->latest('sent_at')
            ->first();
    }

    private function lockoutKey(User $user): string
    {
        return "staff-login-code:{$user->id}";
    }

    private function registerFailedAttempt(User $user, string $limiterKey, int $maxAttempts): void
    {
        $lockMinutes = (int) config('security.staff_login.lock_minutes');

        RateLimiter::hit($limiterKey, $lockMinutes * 60);

        if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
            OperationalLog::warning('staff_login_code_locked', [
                'email' => EmailAddressMasker::mask($user->email),
                'lock_minutes' => $lockMinutes,
            ], $user);
        }
    }

    private function throwLockedException(string $limiterKey): never
    {
        $seconds = RateLimiter::availableIn($limiterKey);

        throw ValidationException::withMessages([
            'code' => __('auth.email_code_locked', [
                'minutes' => (int) ceil($seconds / 60),
                'seconds' => $seconds,
            ]),
        ]);
    }

    private function generateCode(): string
    {
        return (string) random_int(10000000, 99999999);
    }

    private function targetFor(User $user): string
    {
        return Str::lower((string) $user->email);
    }
}
