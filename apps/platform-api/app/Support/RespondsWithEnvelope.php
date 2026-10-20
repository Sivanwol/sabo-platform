<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Sabo\Contracts\Envelope;
use Sabo\Contracts\ServiceCode;

/**
 * Builds the standard API envelope from a route's service code.
 */
final class RespondsWithEnvelope
{
    /**
     * @param  array<string, mixed>|null  $data
     * @param  list<array{code: string, message: string, field?: string}>  $errors
     */
    public static function json(ServiceCode $service, ?array $data = null, array $errors = [], int $status = 200): JsonResponse
    {
        if ($errors !== []) {
            $status = $status === 200 ? 422 : $status;
        }

        return response()->json(Envelope::make($service, $data, $errors), $status);
    }
}
