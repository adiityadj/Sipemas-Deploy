<?php

use App\Http\Middleware\EnsureVerifiedResidency;
use App\Http\Middleware\RequireRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => RequireRole::class,
            'residency.verified' => EnsureVerifiedResidency::class,
        ]);
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->landingRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['identifier', 'nik', 'phone', 'address', 'token']);
    })->create();
