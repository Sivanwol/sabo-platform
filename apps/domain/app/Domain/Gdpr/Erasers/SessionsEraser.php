<?php

namespace App\Domain\Gdpr\Erasers;

use App\Domain\Gdpr\AccountDataEraser;
use App\Models\User;
use App\Models\UserSession;

class SessionsEraser implements AccountDataEraser
{
    public function erase(User $user): void
    {
        // Reuse the same revoked_at signal UserSessionManager::revoke() sets and
        // TrackUserSessions checks via isRevoked(): once flagged, the next request
        // forces a logout. Bulk update covers ALL of the user's sessions.
        // ponytail: we only flag revoked_at; the serialized session payload is left to
        // the session GC rather than destroying each via the handler (no current session
        // handler exists in the command context). It is treated as revoked immediately.
        UserSession::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $user->securityEvents()->update([
            'ip_address' => null,
            'user_agent' => null,
            'device_summary' => null,
        ]);
    }
}
