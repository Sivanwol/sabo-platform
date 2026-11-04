<?php

namespace App\Providers;

use App\Sms\GlobalSmsProvider;
use App\Sms\MailpitSmsProvider;
use App\Sms\SmsProvider;
use App\Sms\SmsSender;
use App\Support\RejectDomainDatabase;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->app->singleton(SmsProvider::class, function (): SmsProvider {
            return match ((string) config('sms.driver', 'mailpit')) {
                'globalsms' => new GlobalSmsProvider,
                default => new MailpitSmsProvider,
            };
        });
        $this->app->singleton(SmsSender::class);
    }

    /**
     * Route macros are registered in bootstrap/app.php before routes load.
     */
    public function boot(): void
    {
        // Per edit token: autosave runs every 5 minutes, so 20 a minute is generous.
        RateLimiter::for('content-draft-save', fn (Request $request): Limit => Limit::perMinute(20)->by((string) $request->route('token')));
    }
}
