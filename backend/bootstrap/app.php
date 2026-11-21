<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\TrackPresence;
use App\Http\Middleware\TrackTokenActivity;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureSystemAccessConfigured;
use App\Http\Middleware\TrustProxies;
use App\Http\Middleware\RestrictSuperAdminScope;
use App\Http\Middleware\RestrictSignatureScope;
use App\Http\Middleware\EnsureSessionIsFresh;
use App\Http\Middleware\EnsureDeviceIsAuthorized;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(TrustProxies::class);

        $middleware->alias([
            'role' => CheckRole::class,
            'active.user' => EnsureUserIsActive::class,
            'super.admin' => EnsureSuperAdmin::class,
            'system.guard' => EnsureSystemAccessConfigured::class,
            'super.scope' => RestrictSuperAdminScope::class,
            'signature.scope' => RestrictSignatureScope::class,
            'session.fresh' => EnsureSessionIsFresh::class,
            'presence' => TrackPresence::class,
            'token.activity' => TrackTokenActivity::class,
            'device.guard' => EnsureDeviceIsAuthorized::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
