<?php

use App\Http\Middleware\JobMiddleware;
use App\Http\Middleware\ResetSessionAfterServerRestart;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/auth.php'],
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            ResetSessionAfterServerRestart::class,
        ]);

        $middleware->redirectUsersTo(function (Request $request): string {
            $routes = [
                'admin' => 'admin.dashboard',
                'manager' => 'manager.dashboard',
                'customer' => 'customer.dashboard',
                'employee' => 'employee.dashboard',
                'supplier' => 'supplier.dashboard',
            ];
            $role = strtolower(trim($request->user()?->role?->name ?? ''));

            abort_unless(isset($routes[$role]), 403);

            return route($routes[$role]);
        });

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'job' => JobMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
