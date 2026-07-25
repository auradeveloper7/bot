<?php

use App\Http\Middleware\EnsureMiniAppStorefront;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // TLS often terminates at a reverse proxy/tunnel (e.g. HTTPS public URL → HTTP origin).
        // Without this, Vite/asset URLs become http:// on an https:// page and Telegram Web
        // blocks them (CSP / mixed content) → blank Mini App.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            SecurityHeaders::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'telegram/webhook/*',
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'platform_admin' => EnsurePlatformAdmin::class,
            'miniapp' => EnsureMiniAppStorefront::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
