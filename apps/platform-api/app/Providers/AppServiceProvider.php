<?php

namespace App\Providers;

use App\Support\RejectDomainDatabase;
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
     * Route macros are registered in bootstrap/app.php before routes load.
     */
    public function boot(): void
    {
        //
    }
}
