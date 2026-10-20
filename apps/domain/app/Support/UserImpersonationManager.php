<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserImpersonationManager
{
    public function __construct(private readonly StaffRoleHierarchy $hierarchy) {}

    public function canStart(?User $actor, User $target, Request $request): bool
    {
        if ($request->hasSession() && $request->session()->has('impersonation.impersonator_id')) {
            return false;
        }

        return $target->canAuthenticate()
            && $target->hasCompletedOnboarding()
            && $this->hierarchy->canMutate($actor, $target);
    }

    public function start(Request $request, User $target): User
    {
        $actor = $request->user();

        abort_unless($actor instanceof User && $this->canStart($actor, $target, $request), 403);

        $request->session()->put('impersonation', [
            'impersonator_id' => $actor->id,
            'impersonator_name' => $actor->name,
            'impersonator_email' => $actor->email,
            'impersonated_id' => $target->id,
            'impersonated_name' => $target->name,
            'impersonated_email' => $target->email,
            'started_at' => now()->toIso8601String(),
            'return_url' => route('filament.admin.resources.users.index'),
        ]);

        activity()
            ->causedBy($actor)
            ->performedOn($target)
            ->withProperties(['target_user_id' => $target->id])
            ->log('user_impersonation_started');

        app(UserModerationManager::class)->record(
            actor: $actor,
            target: $target,
            action: 'impersonation_started',
            statusFrom: $target->status,
            statusTo: $target->status,
        );

        Auth::loginUsingId($target->id);
        $request->session()->regenerate();

        return $target;
    }

    public function stop(Request $request): ?User
    {
        $impersonatorId = $request->session()->get('impersonation.impersonator_id');

        if (! is_string($impersonatorId) || blank($impersonatorId)) {
            return null;
        }

        $impersonator = User::query()->find($impersonatorId);
        $currentUser = $request->user();

        if (! $impersonator || ! $impersonator->hasAnyRole(['super_admin', 'admin'])) {
            $request->session()->forget('impersonation');

            return null;
        }

        activity()
            ->causedBy($impersonator)
            ->performedOn($currentUser instanceof User ? $currentUser : $impersonator)
            ->withProperties(['impersonated_user_id' => $currentUser instanceof User ? $currentUser->id : null])
            ->log('user_impersonation_stopped');

        if ($currentUser instanceof User) {
            app(UserModerationManager::class)->record(
                actor: $impersonator,
                target: $currentUser,
                action: 'impersonation_stopped',
                statusFrom: $currentUser->status,
                statusTo: $currentUser->status,
            );
        }

        Auth::loginUsingId($impersonator->id);
        $request->session()->regenerate();
        $request->session()->forget('impersonation');

        return $impersonator;
    }

    /**
     * @return array{active: bool, impersonator: array{id: string, name: string, email: string}|null, impersonated: array{id: string, name: string, email: string}|null, started_at: string|null, stop_url: string, return_url: string}
     */
    public function sharedPayload(Request $request): array
    {
        return [
            'active' => $request->session()->has('impersonation.impersonator_id'),
            'impersonator' => $this->sessionUser($request, 'impersonator'),
            'impersonated' => $this->sessionUser($request, 'impersonated'),
            'started_at' => $request->session()->get('impersonation.started_at'),
            'stop_url' => route('impersonation.stop'),
            'return_url' => route('filament.admin.resources.users.index'),
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $metadata
     */
    public function recordProfileUpdate(Request $request, User $target, array $changes, array $metadata = []): void
    {
        if ($changes === []) {
            return;
        }

        $impersonatorId = $request->session()->get('impersonation.impersonator_id');

        if (! is_string($impersonatorId) || blank($impersonatorId)) {
            return;
        }

        $impersonator = User::query()->find($impersonatorId);

        if (! $impersonator instanceof User) {
            return;
        }

        app(UserModerationManager::class)->record(
            actor: $impersonator,
            target: $target,
            action: 'impersonated_profile_updated',
            statusFrom: $target->status,
            statusTo: $target->status,
            metadata: [
                ...$metadata,
                'route' => $request->route()?->getName(),
                'impersonation_started_at' => $request->session()->get('impersonation.started_at'),
                'impersonated_user_id' => $target->id,
                'changes' => $changes,
            ],
        );
    }

    /**
     * @return array{id: string, name: string, email: string}|null
     */
    private function sessionUser(Request $request, string $prefix): ?array
    {
        $id = $request->session()->get("impersonation.{$prefix}_id");

        if (! is_string($id) || blank($id)) {
            return null;
        }

        return [
            'id' => $id,
            'name' => (string) $request->session()->get("impersonation.{$prefix}_name"),
            'email' => (string) $request->session()->get("impersonation.{$prefix}_email"),
        ];
    }
}
