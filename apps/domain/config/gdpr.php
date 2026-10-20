<?php

use App\Domain\Gdpr\Erasers\AdvertiserProfileEraser;
use App\Domain\Gdpr\Erasers\CreditsForfeiter;
use App\Domain\Gdpr\Erasers\SessionsEraser;
use App\Domain\Gdpr\Erasers\SocialAccountsEraser;
use App\Domain\Gdpr\Erasers\UserPiiEraser;

return [
    'grace_days' => (int) env('GDPR_GRACE_DAYS', 14),

    'erasers' => [
        UserPiiEraser::class,
        AdvertiserProfileEraser::class,
        SocialAccountsEraser::class,
        SessionsEraser::class,
        CreditsForfeiter::class,
    ],
];
