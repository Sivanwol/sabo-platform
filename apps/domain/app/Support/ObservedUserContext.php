<?php

namespace App\Support;

use App\Models\ApplicantLead;
use App\Models\PublishedAd;
use App\Models\User;
use Illuminate\Http\Request;

class ObservedUserContext
{
    /**
     * @return array<string, mixed>|null
     */
    public function payload(?User $user, ?Request $request = null): ?array
    {
        if (! $user instanceof User || $user->isStaff()) {
            return null;
        }

        $user->loadMissing(['advertiserProfile', 'courierProfile']);

        $advertiserProfile = $user->advertiserProfile;
        $courierProfile = $user->courierProfile;

        return array_filter([
            'userId' => (string) $user->id,
            'userName' => $this->userName($user),
            'email' => EmailAddressMasker::mask($user->email),
            'phone' => $this->maskPhone($user->phone),
            'accountType' => $user->account_type,
            'isPublic' => true,
            'ip' => $request?->ip(),
            'advertiserProfileId' => $advertiserProfile?->id,
            'advertiserPublicNumber' => $advertiserProfile !== null ? $user->public_number : null,
            'businessDisplayName' => $advertiserProfile?->display_name,
            'adsCount' => $advertiserProfile === null
                ? null
                : PublishedAd::query()
                    ->where('advertiser_profile_id', $advertiserProfile->id)
                    ->count(),
            'courierProfileId' => $courierProfile?->id,
            'applicationsCount' => $courierProfile === null
                ? null
                : ApplicantLead::query()
                    ->where('custom_answers->courier_user_id', $user->id)
                    ->count(),
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array{id: string, name: string, username: string}
     */
    public function nightwatchUser(User $user): array
    {
        if ($user->isStaff()) {
            return [
                'id' => '',
                'name' => '',
                'username' => '',
            ];
        }

        return [
            'id' => (string) $user->id,
            'name' => $this->userName($user),
            'username' => EmailAddressMasker::mask($user->email),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function postHogPersonProperties(User $user, ?Request $request = null): array
    {
        $payload = $this->payload($user, $request);

        if ($payload === null) {
            return [];
        }

        return [
            'userName' => $payload['userName'],
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'accountType' => $payload['accountType'] ?? null,
            'isPublic' => true,
            'advertiserProfileId' => $payload['advertiserProfileId'] ?? null,
            'advertiserPublicNumber' => $payload['advertiserPublicNumber'] ?? null,
            'courierProfileId' => $payload['courierProfileId'] ?? null,
        ];
    }

    private function userName(User $user): string
    {
        $name = trim((string) ($user->name ?: "{$user->first_name} {$user->last_name}"));

        return $name !== '' ? $name : EmailAddressMasker::mask($user->email);
    }

    private function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (strlen($digits) < 5) {
            return '***';
        }

        return substr($digits, 0, 3).'***'.substr($digits, -2);
    }
}
