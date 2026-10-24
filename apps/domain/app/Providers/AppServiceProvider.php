<?php

namespace App\Providers;

use App\Domain\Fulfillment\FileStorageGateway;
use App\Domain\Fulfillment\NullFileStorageGateway;
use App\Domain\Mail\Contracts\OutboundMailService;
use App\Domain\Mail\LaravelOutboundMailService;
use App\Models\User;
// OutboundMailService remains a no-op stub for legacy call sites; requestors send via platform-api.
use App\Support\ObservedUserContext;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\ServiceProvider;
use Laravel\Nightwatch\Facades\Nightwatch;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // File storage for fulfillment exports is filled in by the platform-api worker.
        $this->app->bind(FileStorageGateway::class, NullFileStorageGateway::class);
        // Staff MFA + transactional templates are owned here — send via Laravel mailer.
        $this->app->bind(OutboundMailService::class, LaravelOutboundMailService::class);
    }

    public function boot(): void
    {
        Nightwatch::user(function (Authenticatable $user): array {
            if (! $user instanceof User) {
                return [
                    'id' => (string) $user->getAuthIdentifier(),
                    'name' => '',
                    'username' => '',
                ];
            }

            return app(ObservedUserContext::class)->nightwatchUser($user);
        });
    }
}
