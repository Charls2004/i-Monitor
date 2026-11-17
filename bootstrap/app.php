<?php

use App\Http\Middleware\EnsureCurrentAgreement;
use App\Http\Middleware\EnsurePasswordUpdated;
use App\Http\Middleware\LogAuthorizationDenials;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'profile.complete' => EnsurePasswordUpdated::class,
        ]);
        $middleware->appendToGroup('web', EnsurePasswordUpdated::class);
        $middleware->appendToGroup('web', EnsureCurrentAgreement::class);
        $middleware->appendToGroup('web', SecurityHeaders::class);
        $middleware->appendToGroup('web', LogAuthorizationDenials::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
