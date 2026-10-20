<?php

namespace App\Domain\Auth;

use App\Domain\Sms\Contracts\OutboundSmsService;
use App\Support\IsraeliPhone;
use App\Support\OperationalLog;
use App\Support\PhoneMfaSettings;
use App\Support\SmsTemplateRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use stdClass;
use Throwable;

class RegistrationPhoneVerification
{
    public const SESSION_KEY = 'phone_verified_for_registration';

    public const CooldownSeconds = 300;

    public const Purpose = 'phone_verification';

    public function __construct(
        private readonly OutboundSmsService $sms,
        private readonly SmsTemplateRenderer $templates,
        private readonly PhoneMfaSettings $settings,
    ) {}

    public function send(string $phone, ?string $firstName = null): void
    {
        abort_unless($this->settings->enabled(), 404);

        $normalized = $this->requireValidPhone($phone);

        if ($this->secondsUntilResend($normalized) > 0) {
            throw ValidationException::withMessages([
                'phone' => __('auth.phone_verification_throttle', [
                    'seconds' => $this->secondsUntilResend($normalized),
                ]),
            ]);
        }

        $code = (string) random_int(100000, 999999);
        $expiresMinutes = (int) config('security.phone_code.expires_minutes', 7);

        DB::table('phone_verification_codes')
            ->where('phone', $normalized)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->update([
                'expires_at' => now(),
                'updated_at' => now(),
            ]);

        $codeId = DB::table('phone_verification_codes')->insertGetId([
            'phone' => $normalized,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'ip' => request()->ip(),
            'sent_at' => now(),
            'expires_at' => now()->addMinutes($expiresMinutes),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        OperationalLog::info('phone_mfa_code_requested', [
            'phone' => $this->mask($normalized),
        ]);

        $message = $this->templates->renderRegistrationCode([
            'code' => $code,
            'first_name' => $firstName,
            'expires_minutes' => $expiresMinutes,
        ]);

        try {
            $result = $this->sms->send($normalized, $message, self::Purpose);
        } catch (Throwable $exception) {
            // Expire the just-inserted code so a failed send does not block resending.
            DB::table('phone_verification_codes')
                ->where('id', $codeId)
                ->update([
                    'expires_at' => now(),
                    'updated_at' => now(),
                ]);

            throw $exception;
        }

        OperationalLog::info('phone_mfa_code_sent', [
            'phone' => $this->mask($normalized),
            'provider_message_id' => $result['provider_message_id'] ?? null,
            'status' => $result['status'] ?? null,
        ]);
    }

    public function verify(Request $request, string $phone, string $code): void
    {
        $normalized = $this->requireValidPhone($phone);

        $limiterKey = $this->lockoutKey($normalized);
        $maxAttempts = (int) config('security.phone_code.max_attempts', 8);

        if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
            $this->throwLockedException($normalized, $limiterKey);
        }

        $record = $this->latestPendingCode($normalized);

        if ($record === null || Carbon::parse($record->expires_at)->isPast()) {
            throw ValidationException::withMessages([
                'phone_code' => __('auth.phone_verification_code_expired'),
            ]);
        }

        if (! Hash::check($code, (string) $record->code_hash)) {
            $this->registerFailedAttempt($normalized, $limiterKey, $maxAttempts);

            throw ValidationException::withMessages([
                'phone_code' => __('auth.phone_verification_code_invalid'),
            ]);
        }

        RateLimiter::clear($limiterKey);

        DB::table('phone_verification_codes')
            ->where('id', $record->id)
            ->update([
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

        $request->session()->put(self::SESSION_KEY, $normalized);

        OperationalLog::info('phone_mfa_code_verified', [
            'phone' => $this->mask($normalized),
        ]);
    }

    public function isVerified(Request $request, ?string $phone): bool
    {
        $normalized = IsraeliPhone::normalize($phone);

        if ($normalized === null) {
            return false;
        }

        return $request->session()->get(self::SESSION_KEY) === $normalized;
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public function secondsUntilResend(string $normalizedPhone): int
    {
        $record = $this->latestPendingCode($normalizedPhone);

        if ($record === null) {
            return 0;
        }

        $availableAt = Carbon::parse($record->sent_at)->addSeconds(self::CooldownSeconds);

        return max(0, (int) now()->diffInSeconds($availableAt, false));
    }

    private function latestPendingCode(string $normalizedPhone): ?stdClass
    {
        return DB::table('phone_verification_codes')
            ->where('phone', $normalizedPhone)
            ->whereNull('verified_at')
            ->latest('sent_at')
            ->first();
    }

    private function requireValidPhone(string $phone): string
    {
        $normalized = IsraeliPhone::normalize($phone);

        if ($normalized === null || ! IsraeliPhone::isValidMobile($normalized)) {
            throw ValidationException::withMessages([
                'phone' => __('validation.custom.phone.regex'),
            ]);
        }

        return $normalized;
    }

    private function registerFailedAttempt(string $normalizedPhone, string $limiterKey, int $maxAttempts): void
    {
        $lockMinutes = (int) config('security.phone_code.lock_minutes', 60);

        RateLimiter::hit($limiterKey, $lockMinutes * 60);

        DB::table('phone_verification_codes')
            ->where('phone', $normalizedPhone)
            ->whereNull('verified_at')
            ->increment('attempts');

        if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
            OperationalLog::warning('phone_code_locked', [
                'phone' => $this->mask($normalizedPhone),
                'lock_minutes' => $lockMinutes,
            ]);
        }
    }

    private function throwLockedException(string $normalizedPhone, string $limiterKey): never
    {
        OperationalLog::warning('phone_mfa_verify_failed', [
            'phone' => $this->mask($normalizedPhone),
            'reason' => 'locked',
        ]);

        $seconds = RateLimiter::availableIn($limiterKey);

        throw ValidationException::withMessages([
            'phone_code' => __('auth.phone_code_locked', [
                'minutes' => (int) ceil($seconds / 60),
                'seconds' => $seconds,
            ]),
        ]);
    }

    private function lockoutKey(string $normalizedPhone): string
    {
        return 'phone-code:'.hash_hmac('sha256', $normalizedPhone, (string) config('app.key'));
    }

    private function mask(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }

        return substr($phone, 0, 3).str_repeat('*', strlen($phone) - 5).substr($phone, -2);
    }
}
