<?php

namespace App\Http\Middleware;

use App\Enums\RuntimeKind;
use App\Models\AiRuntime;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateRuntime
{
    /**
     * Identify a daemon by its token. Only a machine has one: kviqi's server does a hosted
     * runtime's work itself. A runtime is not a guard user, so
     * auth()->user() stays null and every query must filter by its stack.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        $runtime = $token === null ? null : AiRuntime::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('kind', RuntimeKind::Machine)
            ->whereNull('revoked_at')
            ->first();

        if ($runtime === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->attributes->set('runtime', $runtime);

        return $next($request);
    }
}
