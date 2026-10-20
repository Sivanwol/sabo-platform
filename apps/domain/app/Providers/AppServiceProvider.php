<?php

namespace App\Providers;

use App\Domain\Fulfillment\FileStorageGateway;
use App\Domain\Fulfillment\NullFileStorageGateway;
use App\Models\User;
use App\Support\ObservedUserContext;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\ServiceProvider;
use Laravel\Nightwatch\Facades\Nightwatch;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Domain is gRPC-only and makes no outbound calls, so a real gateway
        // binds in the app that runs the export job (platform-api worker).
        $this->app->bind(FileStorageGateway::class, NullFileStorageGateway::class);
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
