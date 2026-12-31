<?php

use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;
use App\Http\Middleware\ReadSessionCookie;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The API has no login page to redirect to: guests get a 401.
        $middleware->redirectGuestsTo(fn () => null);
        $middleware->append(SecurityHeaders::class);
        $middleware->api(prepend: [EncryptCookies::class, ReadSessionCookie::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->dontReport([NotFound::class, RuleViolation::class]);
        $exceptions->render(fn (NotFound $e) => response()->json(['message' => $e->getMessage()], 404));
        $exceptions->render(fn (RuleViolation $e) => response()->json(['message' => $e->getMessage()], 422));
    })->create();
