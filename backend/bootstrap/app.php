<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\VendorApprovedMiddleware;
use App\Http\Middleware\AuditSecurityMiddleware;
use App\Http\Middleware\CustomRateLimitMiddleware;
use App\Http\Middleware\EnsureActiveAccountMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(AuditSecurityMiddleware::class);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'vendor.approved' => VendorApprovedMiddleware::class,
            'rate.limit' => CustomRateLimitMiddleware::class,
            'account.active' => EnsureActiveAccountMiddleware::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
