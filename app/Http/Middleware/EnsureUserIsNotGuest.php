<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes a route to guests: people outside the company who only work in the
 * projects they are added to, without agents, routines or stack settings.
 */
class EnsureUserIsNotGuest
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->canUseStackTools() === false, 403, 'Guests can\'t use this.');

        return $next($request);
    }
}
