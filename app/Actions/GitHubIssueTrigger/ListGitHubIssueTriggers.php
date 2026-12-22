<?php

namespace App\Actions\GitHubIssueTrigger;

use App\Actions\GitHubIssueTrigger\Data\GitHubIssueTriggerAgentOptionData;
use App\Actions\GitHubIssueTrigger\Data\GitHubIssueTriggerData;
use App\Enums\AgentKind;
use App\Models\AiAgent;
use App\Models\GitHubIssueTrigger;
use App\Models\User;
use Illuminate\Support\Collection;

class ListGitHubIssueTriggers
{
    /**
     * List the actor's stack GitHub issue triggers.
     *
     * @return Collection<int, GitHubIssueTriggerData>
     */
    public function handle(User $actor): Collection
    {
        return GitHubIssueTrigger::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', (int) $actor->stack_id)
            ->with(['repository', 'container', 'agent.user'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (GitHubIssueTrigger $trigger): GitHubIssueTriggerData => GitHubIssueTriggerData::fromModel($trigger))
            ->values();
    }

    /**
     * Agents the actor can assign to a GitHub issue trigger (usable coding or general agents).
     *
     * @return Collection<int, GitHubIssueTriggerAgentOptionData>
     */
    public function availableAgents(User $actor): Collection
    {
        return AiAgent::query()
            ->usableBy($actor)
            ->where('kind', '!=', AgentKind::CodeReview->value)
            ->with('user')
            ->orderByRaw("CASE WHEN kind = 'coding' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(fn (AiAgent $agent): GitHubIssueTriggerAgentOptionData => GitHubIssueTriggerAgentOptionData::fromModel($agent))
            ->values();
    }
}
