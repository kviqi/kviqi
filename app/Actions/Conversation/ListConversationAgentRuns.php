<?php

namespace App\Actions\Conversation;

use App\Actions\AgentRun\Data\AgentRunSummaryData;
use App\Actions\AgentRun\ListAgentRuns;
use App\Enums\ConversationKind;
use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Collection;

class ListConversationAgentRuns
{
    public const int LIMIT = 5;

    public function __construct(
        private readonly ListAgentRuns $listAgentRuns,
    ) {}

    /**
     * The latest runs the viewer may see of the agent in their direct conversation with it, newest
     * first, for its details panel. None for a chat, a channel, a conversation with a person, or
     * an agent the viewer may not open, such as a colleague's that wrote to them.
     *
     * @return Collection<int, AgentRunSummaryData>
     */
    public function handle(User $viewer, Conversation $conversation): Collection
    {
        if ($conversation->kind !== ConversationKind::Direct) {
            return collect();
        }

        $agent = AiAgent::query()
            ->viewableBy($viewer)
            ->whereIn('user_id', $conversation->participants()->where('user_id', '!=', $viewer->id)->select('user_id'))
            ->first();

        return $agent === null ? collect() : $this->listAgentRuns->handle($viewer, $agent, self::LIMIT);
    }
}
