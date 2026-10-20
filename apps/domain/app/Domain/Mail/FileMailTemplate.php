<?php

namespace App\Domain\Mail;

use Illuminate\Support\Arr;

class FileMailTemplate
{
    public function __construct(
        public readonly string $key,
        public readonly string $subject,
        public readonly string $htmlView,
        public readonly string $textView,
        public readonly ?string $actionLabel = null,
        public readonly ?string $actionUrlContextKey = null,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function actionUrl(array $context): ?string
    {
        if ($this->actionUrlContextKey === null) {
            return null;
        }

        $value = Arr::get($context, $this->actionUrlContextKey);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
