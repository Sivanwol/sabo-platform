<?php

namespace App\Domain\Publishing\Actions;

class ApplicantValidationResult
{
    /**
     * @param  array<int, string>  $errors
     */
    public function __construct(
        public bool $accepted,
        public string $matchStatus,
        public string $paymentMatchStatus,
        public array $errors = [],
    ) {}
}
