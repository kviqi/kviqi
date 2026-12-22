<?php

namespace App\Actions\GitHubCiTrigger;

use App\Actions\GitHubCiTrigger\Data\GitHubCiTriggerData;
use App\Models\GitHubCiTrigger;
use App\Models\User;
use Illuminate\Support\Collection;

class ListGitHubCiTriggers
{
    /**
     * List the actor's stack GitHub CI failure triggers.
     *
     * @return Collection<int, GitHubCiTriggerData>
     */
    public function handle(User $actor): Collection
    {
        return GitHubCiTrigger::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', (int) $actor->stack_id)
            ->with(['repository', 'container', 'agent.user'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (GitHubCiTrigger $trigger): GitHubCiTriggerData => GitHubCiTriggerData::fromModel($trigger))
            ->values();
    }
}
