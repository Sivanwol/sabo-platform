<?php

namespace App\Mail;

use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Loads admin/platform HTML mail templates and subjects from the manifest.
 */
final class MailTemplateCatalog
{
    /**
     * @return array{subject: string, html: string, required: list<string>, optional: list<string>}
     */
    public function get(string $kind, string $template): array
    {
        $kind = strtolower(trim($kind));
        $template = trim($template);
        if (! in_array($kind, ['admin', 'platform'], true) || $template === '') {
            throw new ValidationFailed('תבנית הדוא״ל אינה תקינה');
        }

        /** @var array<string, array<string, array{subject: string, file: string, required: list<string>, optional: list<string>}>> $manifest */
        $manifest = require resource_path('mail/templates/manifest.php');
        $entry = $manifest[$kind][$template] ?? null;
        if ($entry === null) {
            throw new NotFound;
        }

        $path = resource_path('mail/templates/'.$entry['file']);
        if (! is_file($path)) {
            throw new NotFound;
        }

        return [
            'subject' => $entry['subject'],
            'html' => (string) file_get_contents($path),
            'required' => $entry['required'],
            'optional' => $entry['optional'],
        ];
    }

    /**
     * Sample tags for Preview / TestSend.
     *
     * @return array<string, string>
     */
    public function sampleData(string $kind, string $template): array
    {
        $meta = $this->get($kind, $template);
        $samples = [
            'name' => 'משתמש לדוגמה',
            'code' => $template === 'login-code' ? '12345' : '12345678',
            'expires_minutes' => '10',
            'reset_url' => 'https://example.com/reset-password/demo',
        ];
        $out = [];
        foreach (array_merge($meta['required'], $meta['optional']) as $tag) {
            $out[$tag] = $samples[$tag] ?? $tag;
        }

        return $out;
    }
}
