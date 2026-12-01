<?php

namespace App\Actions\Conversation;

use App\Actions\Agent\Data\AgentData;
use App\Actions\Agent\ListUsableAgents;
use App\Actions\AgentRun\ListAgentRuns;
use App\Actions\Conversation\Data\ChatAgentData;
use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Collection;

class ListChatAgents
{
    public function __construct(
        private readonly ListUsableAgents $listUsableAgents,
        private readonly ListAgentRuns $listAgentRuns,
    ) {}

    /**
     * Every agent the person can chat with, their own and shared ones, by name: each with the run
     * it is busy with and the person's direct conversation with it, also before its first message.
     *
     * @return Collection<int, ChatAgentData>
     */
    public function handle(User $viewer): Collection
    {
        $agents = $this->listUsableAgents->models($viewer);
        $activeRuns = $this->listAgentRuns->latestActive($viewer, $agents);
        $pairKeys = $agents
            ->filter(fn (AiAgent $agent): bool => $agent->user !== null)
            ->mapWithKeys(fn (AiAgent $agent): array => [$agent->id => Conversation::pairKey($viewer, $agent->user)]);
        $conversationIds = $pairKeys->isEmpty()
            ? collect()
            : Conversation::query()->whereIn('pair_key', $pairKeys->values())->withParticipant($viewer)->pluck('public_id', 'pair_key');

        return $agents->toBase()->map(fn (AiAgent $agent): ChatAgentData => new ChatAgentData(
            agent: AgentData::fromModel($agent, $viewer),
            active_run: $activeRuns->get($agent->id),
            conversation_public_id: $conversationIds->get($pairKeys->get($agent->id)),
        ));
    }
}
