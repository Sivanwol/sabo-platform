<?php

namespace App\Domain\Onboarding;

enum VerificationChannel: string
{
    case Phone = 'phone';
    case Email = 'email';
}
