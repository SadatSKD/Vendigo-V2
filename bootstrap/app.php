<?php

use App\Http\Middleware\AuthenticateMachine;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureApproved;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureRole::class,
            'approved' => EnsureApproved::class,
            'machine.auth' => AuthenticateMachine::class,
        ]);

        $middleware->appendToGroup('web', EnsureActive::class);

        // Payment gateway callbacks are posted by SSLCommerz, not by a browser form (M2-1).
        $middleware->validateCsrfTokens(except: ['pay/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
