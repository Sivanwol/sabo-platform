<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PostHogAnalytics
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly ObservedUserContext $users,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function capture(
        string $event,
        array $properties = [],
        ?User $user = null,
        bool $important = false,
        ?string $distinctId = null,
    ): void {
        if (! $this->shouldCapture($important)) {
            return;
        }

        $payload = [
            'api_key' => $this->projectKey(),
            'event' => $this->eventName($event),
            'distinct_id' => $this->distinctId($user, $distinctId),
            'properties' => $this->safeProperties($properties),
        ];

        $this->send($payload);
    }

    public function identify(User $user, ?Request $request = null): void
    {
        if ($user->isStaff()) {
            return;
        }

        $properties = $this->users->postHogPersonProperties($user, $request);

        if ($properties === []) {
            return;
        }

        $this->capture('$identify', [
            '$set' => $properties,
        ], $user, important: true);
    }

    private function shouldCapture(bool $important): bool
    {
        if (! $this->enabled() || $this->projectKey() === '') {
            return false;
        }

        if ($important) {
            return true;
        }

        $rate = max(0.0, min(1.0, (float) config('services.posthog.sample_rate', 0.94)));

        if ($rate >= 1.0) {
            return true;
        }

        if ($rate <= 0.0) {
            return false;
        }

        return random_int(1, 1_000_000) <= (int) round($rate * 1_000_000);
    }

    private function projectKey(): string
    {
        return trim((string) config('services.posthog.project_key', ''));
    }

    private function enabled(): bool
    {
        return filter_var(config('services.posthog.enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    private function host(): string
    {
        return rtrim((string) config('services.posthog.host', 'https://app.posthog.com'), '/');
    }

    private function distinctId(?User $user, ?string $distinctId): string
    {
        if ($user instanceof User && ! $user->isStaff()) {
            return (string) $user->id;
        }

        return $distinctId !== null && trim($distinctId) !== ''
            ? trim($distinctId)
            : 'server';
    }

    private function eventName(string $event): string
    {
        if (str_starts_with($event, '$')) {
            return $event;
        }

        return str($event)
            ->replaceMatches('/[^A-Za-z0-9]+/', '_')
            ->trim('_')
            ->lower()
            ->toString();
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function safeProperties(array $properties): array
    {
        $blocked = [
            'password',
            'password_hash',
            'password_confirmation',
            'remember_token',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'token',
            'cookie',
            'session_id',
        ];

        return collect($properties)
            ->reject(fn (mixed $value, string $key): bool => in_array(strtolower($key), $blocked, true))
            ->map(fn (mixed $value): mixed => is_array($value) ? $this->safeProperties($value) : $value)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(array $payload): void
    {
        try {
            $this->http
                ->timeout((float) config('services.posthog.timeout', 0.5))
                ->connectTimeout((float) config('services.posthog.connect_timeout', 0.25))
                ->withHeaders($this->requestHeaders())
                ->asJson()
                ->post($this->host().'/i/v0/e/', $payload);
        } catch (Throwable $exception) {
            Log::warning('PostHog capture skipped after transport failure.', [
                'event' => $payload['event'] ?? null,
                'exception_class' => $exception::class,
                'exception_message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function requestHeaders(): array
    {
        return array_filter([
            'X-Request-ID' => RequestIds::requestId(),
            'Correlation-ID' => RequestIds::correlationId(),
        ], fn (?string $value): bool => $value !== null && $value !== '');
    }
}
