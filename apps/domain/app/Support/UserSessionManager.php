<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;

class UserSessionManager
{
    public const MaxActiveSessions = 3;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function payloadFor(User $user): array
    {
        return UserSession::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest('last_activity_at')
            ->limit(10)
            ->get()
            ->map(fn (UserSession $session): array => [
                'id' => $session->id,
                'is_current' => $session->session_id === request()->session()->getId(),
                'ip_address' => $session->ip_address,
                'browser' => $session->browser,
                'last_activity_at' => $session->last_activity_at?->format('Y-m-d H:i'),
                'expires_at' => $session->expires_at?->format('Y-m-d H:i'),
            ])
            ->all();
    }

    public function touch(Request $request, User $user): UserSession
    {
        $session = $request->session();

        $record = UserSession::query()->updateOrCreate(
            ['session_id' => $session->getId()],
            [
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'browser' => $this->browserFromUserAgent($request->userAgent()),
                'user_agent' => $request->userAgent(),
                'last_activity_at' => now(),
                'expires_at' => now()->addMinutes((int) config('session.lifetime', 120)),
                'revoked_at' => null,
            ],
        );

        $this->revokeOverflowSessions($user, $session);

        return $record;
    }

    public function isRevoked(string $sessionId): bool
    {
        return UserSession::query()
            ->where('session_id', $sessionId)
            ->where(function ($query): void {
                $query
                    ->whereNotNull('revoked_at')
                    ->orWhere('expires_at', '<=', now());
            })
            ->exists();
    }

    public function revokeOtherSessions(User $user, Session $currentSession): int
    {
        $sessions = UserSession::query()
            ->where('user_id', $user->id)
            ->where('session_id', '!=', $currentSession->getId())
            ->whereNull('revoked_at')
            ->get();

        $sessions->each(fn (UserSession $session): bool => $this->revoke($session, $currentSession));

        return $sessions->count();
    }

    private function revokeOverflowSessions(User $user, Session $currentSession): void
    {
        $overflow = UserSession::query()
            ->where('user_id', $user->id)
            ->where('session_id', '!=', $currentSession->getId())
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest('last_activity_at')
            ->skip(self::MaxActiveSessions - 1)
            ->take(25)
            ->get();

        $overflow->each(fn (UserSession $session): bool => $this->revoke($session, $currentSession));
    }

    private function revoke(UserSession $session, Session $currentSession): bool
    {
        $session->forceFill(['revoked_at' => now()])->save();
        $currentSession->getHandler()->destroy($session->session_id);

        return true;
    }

    private function browserFromUserAgent(?string $userAgent): string
    {
        if ($userAgent === null) {
            return 'לא ידוע';
        }

        return match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => str($userAgent)->limit(60)->toString(),
        };
    }
}
