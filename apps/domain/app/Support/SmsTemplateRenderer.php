<?php

namespace App\Support;

use App\Models\ApplicationSetting;
use Illuminate\Support\Facades\Schema;

class SmsTemplateRenderer
{
    public const SETTINGS_KEY = 'sms.templates';

    public const REGISTRATION_CODE = 'registration_code';

    /**
     * Render an SMS template body for the given purpose key.
     *
     * @param  array<string, mixed>  $vars
     */
    public function render(string $key, array $vars = []): string
    {
        $template = $this->template($key);

        $vars = [
            'app_name' => (string) config('app.name'),
            ...$vars,
        ];

        return preg_replace_callback('/{{\s*([a-zA-Z0-9_.-]+)\s*}}/', function (array $matches) use ($vars): string {
            return (string) data_get($vars, $matches[1], $matches[0]);
        }, $template) ?? $template;
    }

    /**
     * Render the registration verification code SMS body.
     *
     * @param  array<string, mixed>  $vars
     */
    public function renderRegistrationCode(array $vars = []): string
    {
        return $this->render(self::REGISTRATION_CODE, $vars);
    }

    private function template(string $key): string
    {
        $template = data_get($this->templates(), $key);

        if (is_string($template) && $template !== '') {
            return $template;
        }

        return (string) data_get(config('sms.templates'), $key, '');
    }

    /**
     * @return array<string, mixed>
     */
    private function templates(): array
    {
        if (! Schema::hasTable((new ApplicationSetting)->getTable())) {
            return (array) config('sms.templates', []);
        }

        $stored = ApplicationSetting::query()
            ->where('key', self::SETTINGS_KEY)
            ->first()?->value;

        if (is_array($stored) && $stored !== []) {
            return $stored;
        }

        return (array) config('sms.templates', []);
    }
}
