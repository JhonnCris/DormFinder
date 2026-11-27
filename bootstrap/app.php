<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureRole;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind a load balancer or proxy (Cloud, Nginx, Cloudflare) the real client IP and https come from its headers.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->alias(['role' => EnsureRole::class, 'verified.email' => \App\Http\Middleware\EnsureEmailVerified::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
