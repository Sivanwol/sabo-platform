<?php

namespace App\Mail;

use App\Domain\Mail\FileMailTemplate;
use Illuminate\Mail\Mailable;

class TemplatedMail extends Mailable
{
    public readonly string $templateKey;

    public readonly ?string $actionUrl;

    public readonly ?string $actionLabel;

    /**
     * @param  array<int, array{disk: string, path: string, name?: string|null, mime?: string|null}>  $attachments
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly FileMailTemplate $template,
        public readonly string $subjectLine,
        public readonly array $context = [],
        public readonly array $storageAttachments = [],
    ) {
        $this->templateKey = $template->key;
        $this->actionUrl = $template->actionUrl($context);
        $this->actionLabel = $template->actionLabel;
    }

    public function build(): self
    {
        $mail = $this
            ->subject($this->subjectLine)
            ->view($this->template->htmlView)
            ->text($this->template->textView)
            ->with([
                ...$this->context,
                'templateKey' => $this->templateKey,
                'subjectLine' => $this->subjectLine,
                'actionUrl' => $this->actionUrl,
                'actionLabel' => $this->actionLabel,
            ]);

        foreach ($this->storageAttachments as $attachment) {
            $mail->attachFromStorageDisk(
                $attachment['disk'],
                $attachment['path'],
                $attachment['name'] ?? null,
                array_filter([
                    'mime' => $attachment['mime'] ?? null,
                ]),
            );
        }

        return $mail;
    }
}
