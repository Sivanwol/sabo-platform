<?php

namespace App\Domain\Onboarding;

use App\Domain\Mail\Contracts\OutboundMailService;
use App\Models\User;
use App\Support\OnboardingSecurity;
use App\Support\OperationalLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OnboardingVerificationService
{
    public function __construct(
        private readonly OnboardingSecurity $security,
        private readonly OutboundMailService $mail,
    ) {}

    public function verificationRequired(): bool
    {
        return $this->security->requiresVerification();
    }

    public function send(User $user, VerificationChannel $channel): string
    {
        if (! $this->verificationRequired()) {
            $this->markVerified($user, $channel);

            return '000000';
        }

        $target = $this->targetFor($user, $channel);
        $latest = DB::table('onboarding_verification_codes')
            ->where('user_id', $user->id)
            ->where('channel', $channel->value)
            ->where('target', $target)
            ->latest('sent_at')
            ->first();

        if ($latest !== null && now()->parse($latest->sent_at)->gt(now()->subMinutes(3))) {
            throw ValidationException::withMessages([
                $channel->value => __('validation.onboarding_verification_throttled'),
            ]);
        }

        $code = (string) random_int(100000, 999999);

        DB::table('onboarding_verification_codes')->insert([
            'user_id' => $user->id,
            'channel' => $channel->value,
            'target' => $target,
            'code_hash' => Hash::make($code),
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($channel === VerificationChannel::Email) {
            $this->mail->sendTemplate('auth.onboarding_email_code', $user->email, [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'code' => $code,
            ]);
        }

        OperationalLog::info('onboarding_verification_code_sent', [
            'channel' => $channel->value,
            'verification_required' => true,
        ], $user);

        return $code;
    }

    public function verify(User $user, VerificationChannel $channel, ?string $code): void
    {
        if ($this->isAlreadyVerified($user, $channel)) {
            return;
        }

        if (! $this->verificationRequired()) {
            $this->markVerified($user, $channel);

            return;
        }

        $target = $this->targetFor($user, $channel);
        $record = DB::table('onboarding_verification_codes')
            ->where('user_id', $user->id)
            ->where('channel', $channel->value)
            ->where('target', $target)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->latest('sent_at')
            ->first();

        if ($record === null || ! Hash::check((string) $code, (string) $record->code_hash)) {
            throw ValidationException::withMessages([
                "{$channel->value}_code" => __('validation.onboarding_verification_invalid'),
            ]);
        }

        DB::table('onboarding_verification_codes')
            ->where('id', $record->id)
            ->update([
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

        $this->markVerified($user, $channel);
        OperationalLog::info('onboarding_verification_completed', [
            'channel' => $channel->value,
        ], $user);
    }

    public function markVerified(User $user, VerificationChannel $channel): void
    {
        match ($channel) {
            VerificationChannel::Phone => $user->forceFill(['phone_verified_at' => now()])->save(),
            VerificationChannel::Email => $user->forceFill(['email_verified_at' => now()])->save(),
        };
    }

    private function targetFor(User $user, VerificationChannel $channel): string
    {
        $target = match ($channel) {
            VerificationChannel::Phone => $user->phone,
            VerificationChannel::Email => $user->email,
        };

        return Str::lower((string) $target);
    }

    private function isAlreadyVerified(User $user, VerificationChannel $channel): bool
    {
        return match ($channel) {
            VerificationChannel::Phone => $user->phone_verified_at !== null,
            VerificationChannel::Email => $user->email_verified_at !== null,
        };
    }
}
