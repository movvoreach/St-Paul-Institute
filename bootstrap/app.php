<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\Access\AuthorizationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render terminates TLS at its proxy and supplies the forwarded request headers.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->api(append: [\App\Http\Middleware\SetApiLocale::class]);
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Authorization failures are useful operational alerts in this deployment.
        $exceptions->stopIgnoring(AuthorizationException::class);
        $exceptions->report(function (\Throwable $exception): void {
            app(\App\Services\TelegramExceptionReporter::class)->send($exception);
        });
    })->create();
