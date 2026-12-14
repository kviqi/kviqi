<?php

use App\Http\Middleware\AuthenticateRuntime;
use App\Http\Middleware\AuthenticateRunToken;
use App\Http\Middleware\EnsurePersonalMcpAccess;
use App\Http\Middleware\EnsureUserHasStack;
use App\Http\Middleware\EnsureUserIsNotGuest;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\MarkKviqiInUse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'accent', 'sidebar_state']);

        $middleware->alias([
            'has.stack' => EnsureUserHasStack::class,
            'not.guest' => EnsureUserIsNotGuest::class,
            'runtime' => AuthenticateRuntime::class,
            'run-token' => AuthenticateRunToken::class,
            'personal-mcp' => EnsurePersonalMcpAccess::class,
            'abilities' => CheckAbilities::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            MarkKviqiInUse::class,
        ]);

        $middleware->api(append: [
            MarkKviqiInUse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token', 'api_key', 'secret']);

        // The API and MCP always answer in JSON. So does a page's own request for data (Inertia's
        // `useHttp`), which asks for JSON without being a page visit and reads a 422's errors.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'mcp', 'mcp/*')
                || ($request->expectsJson() && ! $request->hasHeader('X-Inertia')),
        );
    })->create();
