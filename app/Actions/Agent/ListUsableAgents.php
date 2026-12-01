<?php

namespace App\Actions\Agent;

use App\Actions\Agent\Data\AgentData;
use App\Actions\Agent\Helpers\LoadAgentDetails;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class ListUsableAgents
{
    public function __construct(
        private readonly LoadAgentDetails $loadAgentDetails,
    ) {}

    /**
     * The agents the person can use now, their own and shared ones, ordered by name, such as to
     * start a chat with or to start on a task.
     *
     * @return Collection<int, AgentData>
     */
    public function handle(User $user): Collection
    {
        return $this->models($user)
            ->toBase()
            ->map(fn (AiAgent $agent): AgentData => AgentData::fromModel($agent, $user));
    }

    /**
     * The same agents as models, with what `AgentData` reads loaded.
     *
     * @return EloquentCollection<int, AiAgent>
     */
    public function models(User $user): EloquentCollection
    {
        return $this->loadAgentDetails->query(AiAgent::query())
            ->usableBy($user)
            ->orderBy('name')
            ->get();
    }
}
