<?php

namespace App\Domains\Authentication\Middleware;

use App\Domains\Authentication\Services\WebSession;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Use after auth:sanctum on every admin panel route. The user is read from the database
 * on each request, so a deactivation or a new user type applies at once.
 */
class EnsureStaffSession
{
    public function __construct(private readonly WebSession $webSession) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Without a session the request came with an API token, which is for the rider app.
        if (! $request->hasSession()) {
            throw new AuthenticationException;
        }

        $session = $request->session();

        if (! $this->webSession->isCurrent($session) || ! $request->user()->canUseWebPanel()) {
            $this->webSession->end($session);

            throw new AuthenticationException;
        }

        $this->webSession->touch($session);

        return $next($request);
    }
}
