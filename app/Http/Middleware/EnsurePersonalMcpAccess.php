<?php

namespace App\Http\Middleware;

use App\Mcp\Access\ToolAccess;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\AccessToken;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsurePersonalMcpAccess
{
    /**
     * Let a person into the personal MCP server only with a token made for it: a personal
     * API token with full abilities, like the API needs, or an OAuth token with the
     * `mcp:use` scope. A session or any other token is turned away, and so is anyone who
     * is not a person in a stack. Runs after `auth:sanctum,api`.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->hasMcpToken($user)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->isPerson() || ! $user->hasStack()) {
            return response()->json(['message' => 'Only people in a stack can use the kviqi MCP server.'], 403);
        }

        // A platform admin acts as a stack admin here, so lookups, gates and actions stay in their stack.
        Auth::setUser(ToolAccess::withinOwnStack($user));

        return $next($request);
    }

    private function hasMcpToken(User $user): bool
    {
        $token = $user->currentAccessToken();

        return match (true) {
            $token instanceof PersonalAccessToken => $token->can('*'),
            $token instanceof AccessToken => $token->can(Registrar::OAUTH_SCOPE),
            default => false,
        };
    }
}
