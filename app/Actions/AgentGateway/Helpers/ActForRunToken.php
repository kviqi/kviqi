<?php

namespace App\Actions\AgentGateway\Helpers;

use App\Models\AiRunToken;
use Illuminate\Support\Facades\Auth;

/**
 * Acts for the run behind a run token: the gateway's context (`RunGatewayContext`), signed in as
 * the agent's own user, so anything a tool writes is authored by the agent. The token must be
 * live, and belong to an agent's run in the agent's own stack. Used by the HTTP gateway on every
 * call (`AuthenticateRunToken`) and by a run on an API machine, which calls the tools in-process.
 */
class ActForRunToken
{
    public function __construct(
        private readonly RunGatewayContext $runGatewayContext,
    ) {}

    /**
     * The token acted for, or null when it can't be.
     */
    public function handle(?string $token): ?AiRunToken
    {
        $runToken = $token === null ? null : AiRunToken::query()
            ->live()
            ->with(['attempt.run.agent.user', 'attempt.run.requester'])
            ->where('token_hash', AiRunToken::hash($token))
            ->first();

        $run = $runToken?->attempt->run;
        $agentUser = $run?->agent?->user;

        if ($runToken === null || $run === null || $agentUser === null || ! $agentUser->isAgent() || $agentUser->is_admin || (int) $agentUser->stack_id !== (int) $run->stack_id) {
            return null;
        }

        $this->runGatewayContext->actFor($runToken);
        Auth::setUser($agentUser);

        return $runToken;
    }
}
