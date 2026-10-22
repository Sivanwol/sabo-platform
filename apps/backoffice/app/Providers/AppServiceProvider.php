<?php

namespace App\Providers;

use App\Auth\StaffUserProvider;
use App\Support\RejectDomainDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Sabo\Contracts\DomainClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Refuse the domain database URL. This app has no domain credentials.
     */
    public function register(): void
    {
        RejectDomainDatabase::check(env('DATABASE_URL'), env('DB_URL'));
        $this->app->singleton(
            DomainClient::class,
            fn (): DomainClient => new DomainClient((string) (getenv('DOMAIN_GRPC_ADDR') ?: 'domain:9001')),
        );
    }

    /**
     * Staff auth goes through domain gRPC, not Eloquent.
     */
    public function boot(): void
    {
        Auth::provider('staff', fn ($app, array $config): StaffUserProvider => new StaffUserProvider);

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
