<?php

namespace App\Domain\Onboarding;

use App\Domain\Mail\Contracts\OutboundMailService;
use App\Enums\AccountType;
use App\Models\User;

class OnboardingWelcomeMailer
{
    public function __construct(private readonly OutboundMailService $mail) {}

    public function send(User $user): void
    {
        if ((string) $user->email === '') {
            return;
        }

        $isAdvertiser = $user->account_type === AccountType::Advertiser->value;

        $templateKey = $isAdvertiser
            ? 'onboarding.welcome_advertiser'
            : 'onboarding.welcome_delivery';

        $context = [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'action_url' => $isAdvertiser
                ? route('dashboard')
                : route('board.ads.index'),
        ];

        if ($isAdvertiser) {
            $balance = $user->advertiserProfile?->wallet?->balance_credits;

            if ($balance !== null) {
                $context['credits'] = ['balance' => $balance];
            }
        }

        $this->mail->sendTemplate($templateKey, $user->email, $context);
    }
}
