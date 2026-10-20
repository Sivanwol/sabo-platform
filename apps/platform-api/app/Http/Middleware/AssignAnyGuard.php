<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accepts a request whose X-Guard header matches any of the named guards.
 */
final class AssignAnyGuard
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $token = (string) $request->header('X-Guard', 'guest');

        if (! in_array($token, $guards, true)) {
            abort(401);
        }

        $request->attributes->set('guard', $token);

        return $next($request);
    }
}
