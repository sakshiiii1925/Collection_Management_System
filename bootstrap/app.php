<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'role_or_super_admin' => \App\Http\Middleware\RoleOrSuperAdmin::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        // Spatie permission/role middleware denial -> friendly redirect for web requests
        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, Request $request) {
            if ($request->expectsJson() || !$request->user()) {
                return null; // default handling (403 JSON / login redirect)
            }

            $route = $request->user()->dashboardRoute();

            if ($route && !$request->routeIs($route)) {
                return redirect()->route($route)->with(
                    'access_denied',
                    'You do not have permission to access this module.'
                );
            }

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
