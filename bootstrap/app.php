<?php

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
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            '2fa' => \App\Http\Middleware\EnsureTwoFactor::class,
        ]);

        // Real payment gateways POST callbacks cross-origin without a CSRF token.
        $middleware->validateCsrfTokens(except: ['pay/callback/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Turn "you lack permission" into a gentle redirect instead of a raw 403 page.
        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, $request) {
            if (! $request->expectsJson()) {
                return $request->user()
                    ? redirect()->route('admin.dashboard')->with('error', 'That page is not available for your account.')
                    : redirect()->route('login');
            }
        });
    })->create();
