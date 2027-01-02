<?php

use App\Http\Middleware\EnsureHttps;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\RequestContext;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetSecurityHeaders;
use App\Http\Middleware\ThrottleAuthenticationRoutes;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Reject forged Host headers: only the APP_URL host and its subdomains are accepted.
        $middleware->trustHosts();
        $middleware->insertAfter(TrustProxies::class, EnsureHttps::class);
        $middleware->appendToGroup('web', SetLocale::class);
        $middleware->appendToGroup('web', SetSecurityHeaders::class);
        $middleware->appendToGroup('web', RequestContext::class);
        $middleware->appendToGroup('web', ThrottleAuthenticationRoutes::class);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
