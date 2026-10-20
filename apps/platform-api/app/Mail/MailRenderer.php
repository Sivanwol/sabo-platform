<?php

namespace App\Mail;

use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Replaces {{ tag }} in an HTML mail file. Values are escaped. Unknown tags fail.
 */
final class MailRenderer
{
    /**
     * @param  array<string, string>  $tags
     * @param  list<string>  $required
     * @param  list<string>  $optional
     */
    public function render(string $html, array $tags, array $required, array $optional = []): string
    {
        preg_match_all('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', $html, $found);
        $used = array_values(array_unique($found[1]));
        $allowed = array_merge($required, $optional);
        $missing = array_values(array_diff($required, array_keys($tags)));
        $unknown = array_values(array_diff($used, $allowed));
        if ($missing !== [] || $unknown !== []) {
            throw new ValidationFailed('תבנית הדוא״ל אינה תקינה');
        }

        $rendered = $html;
        foreach ($tags as $name => $value) {
            $rendered = str_replace('{{ '.$name.' }}', htmlspecialchars($value, ENT_QUOTES, 'UTF-8'), $rendered);
        }

        return $rendered;
    }
}
