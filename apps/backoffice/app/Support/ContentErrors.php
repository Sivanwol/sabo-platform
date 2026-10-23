<?php

namespace App\Support;

use Throwable;

/**
 * Hebrew message for a failed content RPC. The domain worker flattens errors to
 * "Class: message" strings, so the class name is the only stable signal.
 */
final class ContentErrors
{
    public static function message(Throwable $e): string
    {
        $text = $e->getMessage();

        return match (true) {
            str_contains($text, 'ConflictStale') => 'העמוד עודכן על ידי משתמש אחר. טענו מחדש ונסו שוב.',
            str_contains($text, 'slug') => 'המזהה (slug) תפוס או שמור למערכת.',
            str_contains($text, 'ValidationFailed') => 'התוכן לא עבר בדיקה. תקנו את השדות ונסו שוב.',
            str_contains($text, 'PermissionDenied'), str_contains($text, 'Forbidden') => 'אין הרשאה לבצע את הפעולה.',
            default => 'הפעולה נכשלה. נסו שוב.',
        };
    }
}
