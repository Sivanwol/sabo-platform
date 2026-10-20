<?php

namespace App\Domain\Gdpr;

use App\Models\AccountDeletionRequest;
use App\Models\User;
use App\Models\UserSecurityEvent;
use App\Support\OperationalLog;
use App\Support\UserSessionManager;

class AccountDeletionService
{
    public function __construct(private readonly UserSessionManager $sessions) {}

    public function request(User $user, ?string $ip = null): AccountDeletionRequest
    {
        $scheduledFor = now()->addDays((int) config('gdpr.grace_days', 14));

        $user->forceFill([
            'deletion_requested_at' => now(),
            'deletion_scheduled_at' => $scheduledFor,
        ])->saveQuietly();

        $deletionRequest = AccountDeletionRequest::query()->create([
            'user_id' => $user->getKey(),
            'requested_at' => now(),
            'scheduled_for' => $scheduledFor,
            'status' => AccountDeletionRequest::STATUS_PENDING,
            'ip' => $ip,
        ]);

        $request = request();

        if ($request->hasSession()) {
            $this->sessions->revokeOtherSessions($user, $request->session());
        }

        $this->recordSecurityEvent($user, 'account_deletion_requested', $ip, [
            'scheduled_for' => $scheduledFor->toIso8601String(),
        ]);

        OperationalLog::info('account_deletion_requested', [
            'user_id' => (string) $user->getKey(),
            'scheduled_for' => $scheduledFor->toIso8601String(),
        ], $user);

        return $deletionRequest;
    }

    public function cancel(User $user): void
    {
        $user->forceFill([
            'deletion_requested_at' => null,
            'deletion_scheduled_at' => null,
        ])->saveQuietly();

        AccountDeletionRequest::query()
            ->where('user_id', $user->getKey())
            ->where('status', AccountDeletionRequest::STATUS_PENDING)
            ->latest('requested_at')
            ->first()
            ?->update([
                'status' => AccountDeletionRequest::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);

        $this->recordSecurityEvent($user, 'account_deletion_cancelled', request()->ip());

        OperationalLog::info('account_deletion_cancelled', [
            'user_id' => (string) $user->getKey(),
        ], $user);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordSecurityEvent(User $user, string $eventType, ?string $ip, array $metadata = []): void
    {
        $userAgent = request()->userAgent();

        UserSecurityEvent::query()->create([
            'user_id' => $user->getKey(),
            'event_type' => $eventType,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'device_summary' => $userAgent === null
                ? 'Unknown device'
                : str($userAgent)->limit(120)->toString(),
            'occurred_at' => now(),
            'metadata' => $metadata,
        ]);
    }
}
