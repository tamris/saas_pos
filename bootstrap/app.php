<?php

use App\Http\Middleware\EnsureTenantActive;
use App\Http\Middleware\IdentifyTenantFromAuth;
use App\Http\Middleware\IdentifyTenantFromSlug;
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
        $middleware->alias([
            'tenant.auth' => IdentifyTenantFromAuth::class,
            'tenant.slug' => IdentifyTenantFromSlug::class,
            'tenant.active' => EnsureTenantActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
