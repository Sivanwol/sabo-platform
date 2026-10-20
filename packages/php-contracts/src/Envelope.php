<?php

namespace Sabo\Contracts;

/**
 * The only HTTP response shape: status, service, data, errors.
 */
final class Envelope
{
    /**
     * @param  array<string, mixed>|list<mixed>|null  $data
     * @param  list<array{code: string, message: string, field?: string}>  $errors
     * @return array{status: bool, service: int, data: mixed, errors: list<array{code: string, message: string, field?: string}>}
     */
    public static function make(ServiceCode $service, mixed $data = null, array $errors = []): array
    {
        return [
            'status' => $errors === [],
            'service' => $service->value,
            'data' => $errors === [] ? $data : null,
            'errors' => $errors,
        ];
    }
}
