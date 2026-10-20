<?php

namespace App\Domain\Auth;

use App\Models\StaffTrustedDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class StaffTrustedDeviceManager
{
    public const COOKIE = 'staff_device';

    public function trust(User $user, Request $request): void
    {
        $token = Str::random(40);
        $days = (int) config('security.staff.trusted_device_days');

        StaffTrustedDevice::query()->create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'expires_at' => now()->addDays($days),
            'last_used_at' => now(),
        ]);

        Cookie::queue(Cookie::make(
            name: self::COOKIE,
            value: $token,
            minutes: $days * 24 * 60,
            httpOnly: true,
            secure: app()->isProduction(),
        ));
    }

    public function isTrusted(User $user, Request $request): bool
    {
        $token = $request->cookie(self::COOKIE);

        if (! is_string($token) || $token === '') {
            return false;
        }

        $device = StaffTrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();

        if ($device === null) {
            return false;
        }

        $device->forceFill(['last_used_at' => now()])->save();

        return true;
    }

    public function purgeExpired(): int
    {
        return StaffTrustedDevice::query()
            ->where('expires_at', '<', now())
            ->delete();
    }
}
