<?php

namespace App\Actions\Conversation;

use App\Actions\Agent\Data\AgentData;
use App\Actions\Agent\ListUsableAgents;
use App\Actions\Conversation\Data\ContainerAgentChatData;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Enums\ConversationKind;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * The agents in a container's chat panel, and the dot on its toggle. A person's chats there are
 * few, so they are read whole: one query for the chats with their unread counts (the definition
 * on `ConversationMessage`, as `BuildConversationData::withUnreadCount()` gives it), one for their
 * agent participants and one for the runs going in them, whatever the number of agents.
 */
class ListContainerAgentChats
{
    public function __construct(
        private readonly ListUsableAgents $listUsableAgents,
        private readonly BuildConversationData $buildConversationData,
    ) {}

    /**
     * Every agent the person can use, by name, each with their latest chat with it in the
     * container (its active chat) and when that chat last changed, the unread messages in all their chats with it there, and
     * whether it is answering in one of them now.
     *
     * @param  Container  $container  one the caller checked the person can see
     * @return Collection<int, ContainerAgentChatData>
     */
    public function handle(User $person, Container $container): Collection
    {
        $agents = $this->listUsableAgents->models($person);
        $agentUserIds = array_values(array_map('intval', $agents->pluck('user_id')->filter()->all()));
        $chats = $this->chats($person, $container, $agentUserIds);
        $workingAgentIds = $chats->isEmpty() ? [] : array_map('intval', AiRun::query()
            ->withoutGlobalScope('stack')
            ->active()
            ->whereIn('conversation_id', $chats->modelKeys())
            ->distinct()
            ->pluck('agent_id')
            ->all());

        return $agents->toBase()->map(function (AiAgent $agent) use ($person, $chats, $workingAgentIds): ContainerAgentChatData {
            $withAgent = $chats->filter(fn (Conversation $chat): bool => $chat->participants
                ->contains(fn (ConversationParticipant $participant): bool => (int) $participant->user_id === (int) $agent->user_id));

            $activeChat = $withAgent->first();

            return new ContainerAgentChatData(
                agent: AgentData::fromModel($agent, $person),
                conversation_public_id: $activeChat?->public_id,
                unread_count: (int) $withAgent->sum(fn (Conversation $chat): int => $this->buildConversationData->unreadCountOf($chat)),
                is_working: in_array((int) $agent->id, $workingAgentIds, true),
                last_activity_at: $activeChat?->updated_at->toIso8601String(),
            );
        })->values();
    }

    /**
     * The unread messages in all the person's chats in the container, whichever agent is in them,
     * for the dot on the panel's toggle.
     *
     * @param  Container  $container  one the caller checked the person can see
     */
    public function unreadCount(User $person, Container $container): int
    {
        return (int) $this->chats($person, $container)
            ->sum(fn (Conversation $chat): int => $this->buildConversationData->unreadCountOf($chat));
    }

    /**
     * The person's chats in the container, latest activity first, with their unread counts and,
     * when agents are given, those of them that take part.
     *
     * @param  list<int>|null  $agentUserIds
     * @return EloquentCollection<int, Conversation>
     */
    private function chats(User $person, Container $container, ?array $agentUserIds = null): EloquentCollection
    {
        $query = Conversation::query()
            ->withoutGlobalScope('stack')
            ->select(['conversations.id', 'conversations.public_id', 'conversations.updated_at'])
            ->where('stack_id', $person->stack_id)
            ->where('container_id', $container->id)
            ->where('kind', ConversationKind::Chat->value)
            ->withParticipant($person)
            ->when($agentUserIds !== null, fn (Builder $withAgents) => $withAgents->with([
                'participants' => fn ($participants) => $participants
                    ->whereIn('user_id', $agentUserIds ?? [])
                    ->select(['id', 'conversation_id', 'user_id']),
            ]))
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        return $this->buildConversationData->withUnreadCount($query, $person)->get();
    }
}
