<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Canonical operational breadcrumbs for Nightwatch + log stacks.
 *
 * Always attaches context_id (cross-service trace key). Prefer this over
 * ad-hoc Log::info calls so redaction and IDs stay consistent.
 */
class OperationalLog
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function info(string $event, array $context = [], ?User $user = null): void
    {
        Log::info('Operational breadcrumb.', self::payload($event, $context, $user));
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function warning(string $event, array $context = [], ?User $user = null): void
    {
        Log::warning('Operational breadcrumb.', self::payload($event, $context, $user));
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function error(string $event, array $context = [], ?User $user = null): void
    {
        Log::error('Operational breadcrumb.', self::payload($event, $context, $user));
    }

    /**
     * Wrap a unit of work (HTTP handler, schedule body, domain call) with start/end logs.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @param  array<string, mixed>  $context
     * @return TReturn
     */
    public static function run(string $event, callable $callback, array $context = [], ?User $user = null): mixed
    {
        $startedAt = hrtime(true);
        self::info($event.'_started', $context, $user);

        try {
            $result = $callback();
            self::info($event.'_completed', [
                ...$context,
                'duration_ms' => self::elapsedMs($startedAt),
            ], $user);

            return $result;
        } catch (Throwable $throwable) {
            self::error($event.'_failed', [
                ...$context,
                'duration_ms' => self::elapsedMs($startedAt),
                'exception_class' => $throwable::class,
                'exception_message' => $throwable->getMessage(),
            ], $user);

            throw $throwable;
        }
    }

    /**
     * Ensure a context_id exists for CLI / schedule / nested service work.
     */
    public static function ensureContextId(): string
    {
        $existing = self::readContextId();

        if ($existing !== null) {
            return $existing;
        }

        $id = RequestIds::contextId() ?? (string) Str::uuid();

        Context::add('context_id', $id);
        Context::add('correlation_id', $id);
        Log::shareContext([
            'context_id' => $id,
            'correlation_id' => $id,
        ]);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private static function payload(string $event, array $context, ?User $user): array
    {
        $contextId = self::ensureContextId();

        return array_filter([
            'event' => str($event)->replaceMatches('/[^A-Za-z0-9]+/', '_')->trim('_')->lower()->toString(),
            'context_id' => $contextId,
            'correlation_id' => $contextId,
            ...LogSanitizer::scrub($context),
            'user_id' => $user instanceof User && ! $user->isStaff() ? (string) $user->id : null,
            'account_type' => $user instanceof User && ! $user->isStaff() ? $user->account_type : null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }

    private static function readContextId(): ?string
    {
        $fromContext = Context::get('context_id') ?? Context::get('correlation_id');

        if (is_string($fromContext) && trim($fromContext) !== '') {
            return trim($fromContext);
        }

        return RequestIds::contextId();
    }

    private static function elapsedMs(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }
}
