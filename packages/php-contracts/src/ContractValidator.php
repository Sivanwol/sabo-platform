<?php

namespace Sabo\Contracts;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;

/**
 * Validates JSON against a schema. Used by callers before send and by the domain on receive.
 */
final class ContractValidator
{
    /**
     * @param  array<string, mixed>  $payload
     * @return list<array{code: string, message: string, field: string}>
     */
    public function errors(array $payload, object $schema): array
    {
        $validator = new Validator();
        $result = $validator->validate(json_decode((string) json_encode($payload)), $schema);
        if ($result->isValid()) {
            return [];
        }
        $formatted = (new ErrorFormatter())->format($result->error());
        $errors = [];
        foreach ($formatted as $pointer => $messages) {
            foreach ((array) $messages as $message) {
                $errors[] = [
                    'code' => ErrorCode::ValidationFailed->value,
                    'message' => (string) $message,
                    'field' => trim((string) $pointer, '/'),
                ];
            }
        }

        return $errors;
    }
}
