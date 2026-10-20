<?php

use App\Http\Middleware\AssignAnyGuard;
use App\Http\Middleware\AssignGuard;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Sabo\Contracts\Envelope;
use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;
use Sabo\Contracts\ServiceCode;

Route::macro('service', function (ServiceCode $code) {
    /** @var Route $this */
    return $this->defaults('service', $code->value);
});

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'guard' => AssignGuard::class,
            'any-guard' => AssignAnyGuard::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (PlatformException $e, Request $request) {
            $service = ServiceCode::tryFrom((int) ($request->route()?->defaults['service'] ?? 0))
                ?? ServiceCode::Unspecified;
            $status = match ($e->errorCode) {
                ErrorCode::NotFound => 404,
                ErrorCode::Forbidden, ErrorCode::PermissionDenied => 403,
                ErrorCode::ConflictStale => 409,
                ErrorCode::RateLimited => 429,
                ErrorCode::ValidationFailed => 422,
                ErrorCode::ResourceBusy, ErrorCode::TransactionFailed, ErrorCode::ProviderFailed => 503,
                default => 500,
            };

            return response()->json(Envelope::make($service, null, [[
                'code' => $e->errorCode->value,
                'message' => $e->getMessage(),
            ]]), $status);
        });
    })->create();
