<?php

namespace App\Http\Middleware;

use App\Actions\AgentRuntime\Helpers\RuntimeAttention;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records, after the response is sent, that the signed-in person is using kviqi, so the runtimes
 * that work for them check in more often. A page reading in the background (a partial reload, or a
 * JSON read) doesn't count, so a tab left open doesn't keep the runtimes busy.
 */
class MarkKviqiInUse
{
    public function __construct(
        private readonly RuntimeAttention $runtimeAttention,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $user = $request->user();

        if ($user !== null && $user->isPerson() && ! $this->isBackgroundRead($request)) {
            defer(fn () => $this->runtimeAttention->mark($user));
        }

        return $response;
    }

    private function isBackgroundRead(Request $request): bool
    {
        return $request->isMethodSafe()
            && ($request->hasHeader('X-Inertia-Partial-Component') || ($request->expectsJson() && ! $request->hasHeader('X-Inertia')));
    }
}
