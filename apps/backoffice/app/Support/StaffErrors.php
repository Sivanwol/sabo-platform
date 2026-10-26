<?php

namespace App\Support;

use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Throwable;

/**
 * Hebrew message for a failed staff RPC. Prefer typed PlatformException; fall
 * back to the flattened "Class: message" wire string when the transport still
 * wraps everything as ProviderFailed.
 */
final class StaffErrors
{
    public static function message(Throwable $e): string
    {
        if ($e instanceof ValidationFailed) {
            return $e->getMessage() !== '' ? $e->getMessage() : 'הנתונים אינם תקינים';
        }
        if ($e instanceof Forbidden || $e instanceof PermissionDenied) {
            return 'אין הרשאה לבצע את הפעולה.';
        }
        if ($e instanceof NotFound) {
            return 'הרשומה לא נמצאה.';
        }

        $text = $e->getMessage();

        return match (true) {
            str_contains($text, 'ValidationFailed') => trim(substr($text, strpos($text, 'ValidationFailed') + strlen('ValidationFailed: '))) ?: 'הנתונים אינם תקינים',
            str_contains($text, 'PermissionDenied'), str_contains($text, 'Forbidden') => 'אין הרשאה לבצע את הפעולה.',
            str_contains($text, 'NotFound') => 'הרשומה לא נמצאה.',
            default => 'הפעולה נכשלה. נסו שוב.',
        };
    }
}
