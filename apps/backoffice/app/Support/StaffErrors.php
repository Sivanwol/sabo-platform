<?php

namespace App\Support;

use Throwable;

/**
 * Hebrew message for a failed staff RPC. The domain worker flattens errors to
 * "Class: message" strings, so the class name is the only stable signal.
 */
final class StaffErrors
{
    public static function message(Throwable $e): string
    {
        $text = $e->getMessage();

        return match (true) {
            str_contains($text, 'ValidationFailed') => trim(substr($text, strpos($text, 'ValidationFailed') + strlen('ValidationFailed: '))) ?: 'הנתונים אינם תקינים',
            str_contains($text, 'PermissionDenied'), str_contains($text, 'Forbidden') => 'אין הרשאה לבצע את הפעולה.',
            str_contains($text, 'NotFound') => 'הרשומה לא נמצאה.',
            default => 'הפעולה נכשלה. נסו שוב.',
        };
    }
}
