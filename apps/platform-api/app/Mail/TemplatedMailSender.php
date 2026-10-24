<?php

namespace App\Mail;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Renders Sabo templates and sends via MAIL_MAILER with short internal retries.
 */
final class TemplatedMailSender
{
    private const MaxAttempts = 3;

    public function __construct(
        private readonly MailTemplateCatalog $catalog = new MailTemplateCatalog,
        private readonly MailRenderer $renderer = new MailRenderer,
        private readonly SaboMailLayout $layout = new SaboMailLayout,
    ) {}

    /**
     * @param  array<string, string>  $data
     * @return array{accepted: bool, provider_message_id: string, error: string}
     */
    public function send(string $kind, string $template, string $to, array $data): array
    {
        $to = strtolower(trim($to));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationFailed('כתובת דוא״ל לא תקינה');
        }

        $meta = $this->catalog->get($kind, $template);
        $stringData = [];
        foreach ($data as $key => $value) {
            $stringData[(string) $key] = (string) $value;
        }
        $body = $this->renderer->render($meta['html'], $stringData, $meta['required'], $meta['optional']);
        $brand = $kind === 'admin' ? 'ניהול סאבו' : 'סאבו';
        $html = $this->layout->wrap($meta['subject'], $body, $brand);

        $lastError = '';
        for ($attempt = 1; $attempt <= self::MaxAttempts; $attempt++) {
            try {
                Mail::html($html, function ($message) use ($to, $meta): void {
                    $message->to($to)->subject($meta['subject']);
                });

                return [
                    'accepted' => true,
                    'provider_message_id' => '',
                    'error' => '',
                ];
            } catch (TransportExceptionInterface $e) {
                $lastError = $e->getMessage();
                Log::warning('mail.send.retry', [
                    'kind' => $kind,
                    'template' => $template,
                    'attempt' => $attempt,
                    'error' => $lastError,
                ]);
                if ($attempt < self::MaxAttempts) {
                    usleep(100_000 * $attempt);
                }
            } catch (Throwable $e) {
                Log::error('mail.send.failed', [
                    'kind' => $kind,
                    'template' => $template,
                    'error' => $e->getMessage(),
                ]);

                return [
                    'accepted' => false,
                    'provider_message_id' => '',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'accepted' => false,
            'provider_message_id' => '',
            'error' => $lastError !== '' ? $lastError : 'send failed',
        ];
    }

    /**
     * @return array{subject: string, html: string}
     */
    public function preview(string $kind, string $template, ?array $data = null): array
    {
        $meta = $this->catalog->get($kind, $template);
        $tags = $data ?? $this->catalog->sampleData($kind, $template);
        $body = $this->renderer->render($meta['html'], $tags, $meta['required'], $meta['optional']);
        $brand = $kind === 'admin' ? 'ניהול סאבו' : 'סאבו';

        return [
            'subject' => $meta['subject'],
            'html' => $this->layout->wrap($meta['subject'], $body, $brand),
        ];
    }
}
