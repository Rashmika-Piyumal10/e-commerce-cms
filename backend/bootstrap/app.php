<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Pure token-based auth (Sanctum bearer). No stateful/CSRF needed.
        $middleware->alias([
            'resolve.store' => \App\Http\Middleware\ResolveStore::class,
            'resolve.store.optional' => \App\Http\Middleware\ResolveStoreOptional::class,
        ]);

        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\ResolveStore::class,
        );
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\ResolveStoreOptional::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
