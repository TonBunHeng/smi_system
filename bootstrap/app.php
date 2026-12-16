<?php

use App\Http\Middleware\ApiLocale;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\Preferences;
use App\Http\Middleware\RequireActiveRole;
use App\Support\ApiErrors;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [Preferences::class]);
        $middleware->api(prepend: [ApiLocale::class]);
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('attendance/*/scan', 'portal', 'submissions') ? route('portal.login') : route('login'));
        $middleware->alias([
            'active.role' => RequireActiveRole::class,
            'permission' => CheckPermission::class,
        ]);
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
        // The mobile API answers every error in one JSON shape, without debug details.
        $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*') ? ApiErrors::render($e) : null);
    })->create();
