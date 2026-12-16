<?php

use App\Http\Middleware\EnsureSameParty;
use App\Http\Middleware\EnsureStaffIsActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetParty;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => Route::group([], __DIR__.'/../routes/webhooks.php'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureStaffIsActive::class,
            'same-party' => EnsureSameParty::class,
            'role' => RoleMiddleware::class,
        ]);

        $middleware->append(SecurityHeaders::class);

        // First, so that everything after it knows which party the page is about.
        $middleware->web(prepend: [SetParty::class]);

        // In production, only APP_URL and its subdomains are answered, so a faked Host
        // header can't end up in a link.
        $middleware->trustHosts();

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->homePath());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
