<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Baca lewat config() agar nilai tetap tersedia setelah config:cache.
        $trustedProxies = \App\Support\TrustedProxy::configured();

        if ($trustedProxies !== null) {
            $middleware->trustProxies(
                at: $trustedProxies,
                headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR,
            );
        }

        $middleware->appendToGroup('web', [
            \App\Http\Middleware\CheckActiveUser::class,
            \App\Http\Middleware\EnsurePasswordIsChanged::class,
            \App\Http\Middleware\AdminIdleTimeout::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
