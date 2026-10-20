<?php

namespace App\Domain\Mail\Exceptions;

use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class OutboundMailFailed extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $templateKey,
        public readonly string $mailer,
        public readonly ?int $mailDeliveryEventId,
        public readonly ?string $fromDomain,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function forTransport(
        TransportExceptionInterface $exception,
        string $templateKey,
        string $mailer,
        ?int $mailDeliveryEventId,
        ?string $fromDomain,
    ): self {
        return new self(
            message: 'Transactional email could not be delivered by the configured mail transport.',
            templateKey: $templateKey,
            mailer: $mailer,
            mailDeliveryEventId: $mailDeliveryEventId,
            fromDomain: $fromDomain,
            previous: $exception,
        );
    }
}
