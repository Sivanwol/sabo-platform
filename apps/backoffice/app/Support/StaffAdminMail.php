<?php

namespace App\Support;

use App\Grpc\PlatformApiGateway;

/**
 * Backoffice is the requestor: sends admin templates through platform-api.
 */
final class StaffAdminMail
{
    public function __construct(private readonly PlatformApiGateway $platform = new PlatformApiGateway) {}

    /**
     * @param  array{email: string, name: string, code: string, expires_minutes: int}  $payload
     */
    public function sendStaffLoginCode(array $payload): bool
    {
        if (($payload['code'] ?? '') === '') {
            return true;
        }

        return $this->platform->sendMail('admin', 'staff-login', $payload['email'], [
            'name' => $payload['name'],
            'code' => $payload['code'],
            'expires_minutes' => (string) $payload['expires_minutes'],
        ])['accepted'];
    }

    public function sendPasswordReset(string $email, string $name, string $token): bool
    {
        $base = rtrim((string) config('app.url'), '/');
        $url = $base.'/reset-password/'.rawurlencode($token).'?email='.rawurlencode($email);

        return $this->platform->sendMail('admin', 'password-reset', $email, [
            'name' => $name,
            'reset_url' => $url,
        ])['accepted'];
    }
}
