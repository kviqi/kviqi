<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasStack
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->hasStack()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Complete workspace onboarding before accessing this resource.',
                ], 403);
            }

            return redirect()->route('onboarding.show');
        }

        return $next($request);
    }
}
