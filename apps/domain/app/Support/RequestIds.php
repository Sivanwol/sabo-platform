<?php

namespace App\Support;

use Illuminate\Http\Request;
use Throwable;

class RequestIds
{
    public static function requestId(?Request $request = null): ?string
    {
        $request ??= request();

        return self::header($request, ['X-Request-ID', 'Request-ID'])
            ?? self::macroValue($request, 'getClientRequestId')
            ?? self::correlationId($request);
    }

    public static function correlationId(?Request $request = null): ?string
    {
        $request ??= request();

        return self::macroValue($request, 'getCorrelationId')
            ?? self::header($request, ['Correlation-ID', 'X-Correlation-ID', 'X-Request-ID', 'Request-ID', 'X-Railway-Request-Id']);
    }

    /**
     * Cross-service / cross-area trace key used in logs and Nightwatch context.
     * Prefer this over request_id when stitching a run across services.
     */
    public static function contextId(?Request $request = null): ?string
    {
        return self::correlationId($request);
    }

    public static function clientRequestId(?Request $request = null): ?string
    {
        $request ??= request();

        return self::macroValue($request, 'getClientRequestId')
            ?? self::header($request, ['Request-ID', 'X-Request-ID']);
    }

    /**
     * @param  array<int, string>  $headers
     */
    private static function header(Request $request, array $headers): ?string
    {
        foreach ($headers as $header) {
            $value = self::sanitize($request->headers->get($header));

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    private static function macroValue(Request $request, string $macro): ?string
    {
        if (! Request::hasMacro($macro)) {
            return null;
        }

        try {
            return self::sanitize($request->{$macro}());
        } catch (Throwable) {
            return null;
        }
    }

    private static function sanitize(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $clean = preg_replace('/[^A-Za-z0-9-]/', '', trim($value));

        return $clean === '' ? null : $clean;
    }
}
