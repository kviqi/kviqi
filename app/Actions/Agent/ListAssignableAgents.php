<?php

namespace App\Actions\Agent;

use App\Actions\Agent\Data\AssignableAgentData;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Support\Collection;

class ListAssignableAgents
{
    /**
     * The agents this person can assign to a task, for the assignee picker.
     *
     * @return Collection<int, AssignableAgentData>
     */
    public function handle(User $user): Collection
    {
        return AiAgent::query()
            ->with(['user', 'runtime' => fn ($runtime) => $runtime->withoutGlobalScopes()->select(['id', 'kind'])])
            ->usableBy($user)
            ->orderBy('name')
            ->get()
            ->map(fn (AiAgent $agent): AssignableAgentData => AssignableAgentData::fromModel($agent));
    }
}
