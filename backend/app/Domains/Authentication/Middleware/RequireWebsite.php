<?php

namespace App\Domains\Authentication\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Sanctum starts a session, and checks CSRF, only for requests from the website's own address. */
class RequireWebsite
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            throw new AccessDeniedHttpException('Sign in from the website.');
        }

        return $next($request);
    }
}
