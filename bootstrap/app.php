<?php

use Illuminate\Database\LostConnectionDetector;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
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
        // MySQL can't be reached (stopped, gone away, or refusing the login): show "Can't connect".
        // Every other database error stays a normal 500. Laravel's own detector decides.
        $exceptions->render(fn (QueryException $exception) => (new LostConnectionDetector)->causedByLostConnection($exception)
            ? response()->view('errors.503', status: 503)
            : null);
    })->create();
