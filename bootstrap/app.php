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
        $proxies = env('TRUSTED_PROXIES');

        if (is_string($proxies) && trim($proxies) !== '') {
            $middleware->trustProxies(
                at: trim($proxies) === '*' ? '*' : array_map('trim', explode(',', $proxies))
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
