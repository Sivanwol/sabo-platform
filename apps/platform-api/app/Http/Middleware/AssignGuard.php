<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reads the guard name from a header so tests and the platform can name the caller.
 */
final class AssignGuard
{
    /**
     * Stamp the named guard onto the request.
     */
    public function handle(Request $request, Closure $next, string $guard): Response
    {
        $token = (string) $request->header('X-Guard', 'guest');
        if ($guard !== 'guest' && $token !== $guard) {
            abort(401);
        }
        $request->attributes->set('guard', $guard);

        return $next($request);
    }
}
