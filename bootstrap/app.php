<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\PassportKeys;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);

        // MCP endpoints are called by AI clients with bearer tokens, not browser forms.
        $middleware->validateCsrfTokens(except: ['mcp', 'mcp/*', 'oauth/token', 'oauth/register']);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Missing or unreadable Passport keys break AI-app (MCP) sign-in with a bare 500.
        // Explain what's wrong instead; the details are in Admin → Settings → MCP.
        $exceptions->render(function (LogicException $e, Request $request) {
            if (! $request->is('oauth/*') || ! str_contains($e->getMessage(), 'key')) {
                return null;
            }

            report($e);

            return response()->view('errors.oauth-keys', ['status' => PassportKeys::status()], 503);
        });
    })->create();
