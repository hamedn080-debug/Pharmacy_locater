<?php

use App\Exceptions\RuleViolation;
use App\Http\Middleware\EnsurePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Every throttle has its own name (third part), or they would all share one counter.
        // The API uses the same session as the pages, so it runs inside the "web"
        // group: cookies, CSRF protection and no tokens to store in the browser.
        then: function (): void {
            Route::middleware(['web', 'throttle:120,1,api'])->prefix('api/v1')->group(base_path('routes/api_v1.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['permission' => EnsurePermission::class]);
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->homePath());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(RuleViolation::class);          // "not enough stock" is an answer, not a bug
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
    })->create();
