<?php

namespace App\Support;

use App\Models\PublishedAd;
use App\Models\User;
use App\Models\UserModerationEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class UserModerationManager
{
    public function __construct(private readonly StaffRoleHierarchy $hierarchy) {}

    public function sendPasswordResetLink(User $actor, User $target): string
    {
        $this->authorizeMutation($actor, $target);

        $status = Password::sendResetLink(['email' => $target->email]);

        $this->record(
            actor: $actor,
            target: $target,
            action: 'password_reset_link_sent',
            statusFrom: $target->status,
            statusTo: $target->status,
            metadata: ['password_status' => $status],
        );

        return $status;
    }

    public function suspend(User $actor, User $target, ?string $reason, ?string $reasonCategory = null, ?string $until = null): void
    {
        $this->authorizeMutation($actor, $target);

        DB::transaction(function () use ($actor, $target, $reason, $reasonCategory, $until): void {
            $statusFrom = $target->status;

            $target->forceFill([
                'status' => 'suspended',
                'suspended_at' => now(),
                'suspended_until' => filled($until) ? $until : null,
                'moderation_reason' => $reason,
                'moderated_by_user_id' => $actor->id,
            ])->save();

            $affectedAds = $this->hideAdvertiserAds($target, 'suspended', $actor, $reason);

            $this->record(
                actor: $actor,
                target: $target,
                action: 'suspended',
                statusFrom: $statusFrom,
                statusTo: 'suspended',
                reason: $reason,
                reasonCategory: $reasonCategory,
                metadata: [
                    'suspended_until' => $until,
                    'affected_ads' => $affectedAds,
                    'subscription_freeze' => 'pending_subscription_model',
                ],
            );
        });
    }

    public function release(User $actor, User $target, ?string $reason = null): void
    {
        $this->authorizeMutation($actor, $target);

        DB::transaction(function () use ($actor, $target, $reason): void {
            $statusFrom = $target->status;

            $target->forceFill([
                'status' => $target->hasCompletedOnboarding() ? 'active' : 'pending',
                'suspended_at' => null,
                'suspended_until' => null,
                'moderation_reason' => $reason,
                'moderated_by_user_id' => $actor->id,
            ])->save();

            $this->record(
                actor: $actor,
                target: $target,
                action: 'released',
                statusFrom: $statusFrom,
                statusTo: $target->status,
                reason: $reason,
            );
        });
    }

    public function ban(User $actor, User $target, string $banTargets, ?string $reason, ?string $reasonCategory = null): void
    {
        $this->authorizeMutation($actor, $target);

        DB::transaction(function () use ($actor, $target, $banTargets, $reason, $reasonCategory): void {
            $statusFrom = $target->status;

            $target->forceFill([
                'status' => 'banned',
                'banned_at' => now(),
                'ban_targets' => $this->normalizeBanTargets($banTargets),
                'moderation_reason' => $reason,
                'moderated_by_user_id' => $actor->id,
            ])->save();

            $affectedAds = $this->hideAdvertiserAds($target, 'removed', $actor, $reason);

            $this->record(
                actor: $actor,
                target: $target,
                action: 'banned',
                statusFrom: $statusFrom,
                statusTo: 'banned',
                reason: $reason,
                reasonCategory: $reasonCategory,
                banTargets: $this->normalizeBanTargets($banTargets),
                metadata: [
                    'affected_ads' => $affectedAds,
                    'subscription_freeze' => 'pending_subscription_model',
                ],
            );
        });
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<int, string>|null  $banTargets
     */
    public function record(
        User $actor,
        User $target,
        string $action,
        ?string $statusFrom = null,
        ?string $statusTo = null,
        ?string $reason = null,
        ?string $reasonCategory = null,
        ?array $banTargets = null,
        array $metadata = [],
    ): UserModerationEvent {
        return UserModerationEvent::query()->create([
            'target_user_id' => $target->id,
            'actor_user_id' => $actor->id,
            'action' => $action,
            'status_from' => $statusFrom,
            'status_to' => $statusTo,
            'reason_category' => $reasonCategory,
            'reason' => $reason,
            'ban_targets' => $banTargets,
            'target_email' => $target->email,
            'target_phone' => $target->phone,
            'target_account_type' => $target->account_type,
            'target_roles' => collect($this->hierarchy->rolesFor($target))->all(),
            'metadata' => $metadata,
        ]);
    }

    private function authorizeMutation(User $actor, User $target): void
    {
        if (! $this->hierarchy->canMutate($actor, $target)) {
            $this->record(
                actor: $actor,
                target: $target,
                action: 'blocked_staff_action',
                statusFrom: $target->status,
                statusTo: $target->status,
                reason: 'Hierarchy denied this moderation action.',
            );

            throw ValidationException::withMessages([
                'user' => __('admin.messages.staff_action_not_allowed'),
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function normalizeBanTargets(string $banTargets): array
    {
        return match ($banTargets) {
            'email' => ['email'],
            'phone' => ['phone'],
            default => ['email', 'phone'],
        };
    }

    /**
     * @return array<int, string>
     */
    private function hideAdvertiserAds(User $target, string $status, User $actor, ?string $reason): array
    {
        $advertiserProfile = $target->advertiserProfile;

        if (! $advertiserProfile) {
            return [];
        }

        $ads = PublishedAd::query()
            ->where('advertiser_profile_id', $advertiserProfile->id)
            ->where('status', 'active')
            ->get();

        $ads->each(function (PublishedAd $ad) use ($status, $actor, $reason): void {
            $ad->forceFill([
                'status' => $status,
                'suspended_at' => $status === 'suspended' ? now() : $ad->suspended_at,
                'ends_at' => $status === 'removed' ? now() : $ad->ends_at,
                'internal_note' => $this->appendAdNote($ad, $actor, $status, $reason),
            ])->save();
        });

        return $ads->pluck('id')->all();
    }

    private function appendAdNote(PublishedAd $ad, User $actor, string $action, ?string $reason): string
    {
        $line = __('platform.staff.audit_note', [
            'action' => __("platform.staff.action_names.{$action}"),
            'user' => $actor->email,
            'time' => now()->toDateTimeString(),
            'reason' => filled($reason) ? $reason : __('platform.staff.no_reason'),
        ]);

        return collect([$ad->internal_note, $line])
            ->filter()
            ->implode(PHP_EOL);
    }
}
