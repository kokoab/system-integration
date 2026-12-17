<?php

use App\Http\Middleware\AnswerWithJson;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\LostConnectionDetector;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // The student app's JSON API, under /api, signed in with Sanctum tokens.
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [AnswerWithJson::class]);

        $middleware->alias([
            'permission' => PermissionMiddleware::class,
        ]);

        // Pages hold personal records: the browser must not keep them, so Back after
        // signing out can't show the previous person's page.
        $middleware->web(append: [SetCacheHeaders::using('no_store;private')]);

        $middleware->redirectGuestsTo(fn () => route('sign-in'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Anything under /api is answered in JSON, including a missing route or a wrong method.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // MySQL can't be reached (stopped, gone away, or refusing the login): show "Can't connect".
        // Every other database error stays a normal 500. Laravel's own detector decides.
        $exceptions->render(function (QueryException $exception, Request $request) {
            if (! (new LostConnectionDetector)->causedByLostConnection($exception)) {
                return null;
            }

            return $request->expectsJson()
                ? response()->json(['message' => "Can't connect. Check your connection."], 503)
                : response()->view('errors.503', status: 503);
        });

        // The app shows these messages as they are, in the website's words.
        $exceptions->render(fn (AuthenticationException $exception, Request $request) => $request->expectsJson()
            ? response()->json(['message' => 'Sign in again.'], 401)
            : null);
        $exceptions->render(fn (ThrottleRequestsException $exception, Request $request) => $request->expectsJson()
            ? response()->json(['message' => 'Too many attempts. Wait a minute, then try again.'], 429, $exception->getHeaders())
            : null);
    })->create();
