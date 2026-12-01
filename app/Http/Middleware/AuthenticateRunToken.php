<?php

namespace App\Http\Middleware;

use App\Actions\AgentGateway\Helpers\ActForRunToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateRunToken
{
    public function __construct(
        private readonly ActForRunToken $actForRunToken,
    ) {}

    /**
     * Identify a run by its run token, on every call. The token stops working as soon
     * as its attempt finishes, is cancelled or fenced, or it expires. During the call,
     * auth()->user() is the agent's own user, so anything it writes is authored by the agent.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->actForRunToken->handle($request->bearerToken()) === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
