<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Every /api request is answered in JSON, even if the caller forgot to ask for it,
// because the controllers shared with the website choose HTML or JSON by this header.
class AnswerWithJson
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
