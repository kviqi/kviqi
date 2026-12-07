<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\AgentApproval\Helpers\BuildAgentApprovalData;
use App\Actions\Container\Data\ContainerSummaryData;
use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Conversation\Data\ConversationData;
use App\Actions\Conversation\Data\ConversationMessageData;
use App\Actions\Conversation\Data\ConversationMessageReactionData;
use App\Actions\Conversation\Data\ConversationParticipantData;
use App\Actions\Conversation\Data\ConversationWorkingAgentData;
use App\Actions\Task\Helpers\VisibleTask;
use App\Enums\AgentRunStatus;
use App\Enums\ConversationNotifications;
use App\Models\AiAgent;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationMessageReaction;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Turns conversations and messages into what one viewer may see. A message keeps
 * its task link only while the viewer can still see that task. Messages must have
 * their `conversation`, `author`, `task.status` and `approval` loaded.
 */
class BuildConversationData
{
    /**
     * How many names a reaction pill's tooltip lists.
     */
    public const int REACTION_NAMES_LIMIT = 10;

    /**
     * The user columns a participant or a message's author shows.
     */
    public const string USER_COLUMNS = 'id,name,email,kind,avatar_emoji';

    public function __construct(
        private readonly VisibleTask $visibleTask,
        private readonly BuildAgentApprovalData $buildAgentApprovalData,
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * Load what a conversation summary needs onto a query of the viewer's conversations, with
     * its unread count from `withUnreadCount()`, its container, how many tasks it is about, and
     * its live runs for the agents working in it.
     *
     * @param  Builder<Conversation>  $query
     * @return Builder<Conversation>
     */
    public function withSummary(Builder $query, User $viewer): Builder
    {
        return $this->withUnreadCount($query, $viewer)
            ->with([
                'participants.user:'.self::USER_COLUMNS,
                'participants.user.agent' => fn ($agent) => $agent->withoutGlobalScope('stack')->withTrashed()->with(['owner:id,name', 'runtime:id,is_shared']),
                'latestMessage.author:'.self::USER_COLUMNS,
                'latestMessage.task.status',
                'latestMessage.approval',
            ])
            ->with(['container' => fn ($container) => $container->withoutGlobalScope('stack')])
            ->withCount(['integrations as tool_count', 'attachedTasks as attached_task_count'])
            ->with(['runs' => fn ($runs) => $runs
                ->withoutGlobalScope('stack')
                ->active()
                ->select(['id', 'public_id', 'conversation_id', 'agent_id', 'requested_by', 'status'])
                ->orderBy('id')]);
    }

    /**
     * Count each conversation's unread messages for the viewer, in the two parts the definition
     * on `ConversationMessage` gives; the approval part only when the viewer has approvals
     * waiting. Read the total with `unreadCountOf()`.
     *
     * @param  Builder<Conversation>  $query
     * @param  list<int>|null  $awaitingApprovalIds  from `AiApproval::awaitingDecisionIdsFor($viewer)`, when the caller has read them already
     * @return Builder<Conversation>
     */
    public function withUnreadCount(Builder $query, User $viewer, ?array $awaitingApprovalIds = null): Builder
    {
        $awaitingApprovalIds ??= AiApproval::awaitingDecisionIdsFor($viewer);

        return $query
            ->withCount(['messages as unread_count' => fn (Builder $messages) => $messages
                ->mergeConstraintsFrom(ConversationMessage::query()->newFor($viewer))])
            ->when($awaitingApprovalIds !== [], fn (Builder $conversations) => $conversations
                ->withCount(['messages as awaiting_decision_count' => fn (Builder $messages) => $messages
                    ->mergeConstraintsFrom(ConversationMessage::query()->awaitingDecisionAlreadyReadBy($viewer, $awaitingApprovalIds))]));
    }

    /**
     * The unread total of a conversation loaded through `withUnreadCount()`.
     */
    public function unreadCountOf(Conversation $conversation): int
    {
        return (int) $conversation->unread_count + (int) ($conversation->awaiting_decision_count ?? 0);
    }

    /**
     * The conversation's participants other than the viewer, from its loaded `participants`.
     *
     * @return Collection<int, ConversationParticipant>
     */
    public function otherParticipants(Conversation $conversation, User $viewer): Collection
    {
        return $conversation->participants
            ->reject(fn (ConversationParticipant $participant): bool => (int) $participant->user_id === (int) $viewer->id)
            ->values();
    }

    /**
     * @param  Collection<int, Conversation>  $conversations  loaded through `withSummary()`
     * @return Collection<int, ConversationData>
     */
    public function summaries(Collection $conversations, User $viewer): Collection
    {
        $usableAgentUserIds = $this->usableAgentUserIds($viewer);
        $visibleContainerIds = $this->visibleContainerIds($conversations, $viewer);

        $latestMessages = collect($this->messages(
            $conversations
                ->map(fn (Conversation $conversation): ?ConversationMessage => $this->withParticipantAuthor($conversation->latestMessage?->setRelation('conversation', $conversation), $conversation))
                ->filter()
                ->values(),
            $viewer,
        ))->keyBy('conversation_public_id');

        return $conversations->map(fn (Conversation $conversation): ConversationData => $this->conversation(
            $conversation,
            $viewer,
            $latestMessages->get($conversation->public_id),
            $this->unreadCountOf($conversation),
            $usableAgentUserIds,
            $visibleContainerIds,
        ));
    }

    /**
     * The agents answering in a conversation, from its live runs (oldest first): each with the
     * viewer's own run of it, which they can stop, and whether it is only waiting to start. An
     * agent no longer in the conversation is left out.
     *
     * @return array<int, ConversationWorkingAgentData>
     */
    private function workingAgents(Conversation $conversation, User $viewer): array
    {
        $agentPublicIds = $conversation->participants
            ->map(fn (ConversationParticipant $participant): ?AiAgent => $participant->user->agent)
            ->filter()
            ->mapWithKeys(fn (AiAgent $agent): array => [$agent->id => $agent->public_id]);

        return $conversation->runs
            ->filter(fn (AiRun $run): bool => $agentPublicIds->has($run->agent_id))
            ->groupBy('agent_id')
            ->map(fn (EloquentCollection $agentRuns, int $agentId): ConversationWorkingAgentData => new ConversationWorkingAgentData(
                agent_public_id: $agentPublicIds->get($agentId),
                run_public_id: $agentRuns->last(fn (AiRun $run): bool => (int) $run->requested_by === (int) $viewer->id)?->public_id,
                is_waiting: $agentRuns->every(fn (AiRun $run): bool => $run->status === AgentRunStatus::Queued),
            ))
            ->values()
            ->all();
    }

    /**
     * One conversation as it appears in the viewer's inbox, loaded the way the inbox loads it.
     */
    public function summaryOf(Conversation $conversation, User $viewer): ConversationData
    {
        $loaded = $this->withSummary(Conversation::query()->withoutGlobalScope('stack')->whereKey($conversation->id), $viewer)->firstOrFail();

        return $this->summaries($loaded->newCollection([$loaded]), $viewer)->firstOrFail();
    }

    /**
     * One message, loading what it shows when it is not loaded yet.
     *
     * @param  ConversationMessage  $message  with its `conversation` loaded
     */
    public function message(ConversationMessage $message, User $viewer): ConversationMessageData
    {
        $message->loadMissing(['author:'.self::USER_COLUMNS, 'task.status', 'approval']);

        return $this->messages($message->newCollection([$message]), $viewer)[0];
    }

    /**
     * @param  Collection<int, ConversationMessage>  $messages
     * @return list<ConversationMessageData>
     */
    public function messages(Collection $messages, User $viewer): array
    {
        /** @var array<int, bool> $taskVisibility */
        $taskVisibility = [];

        $this->loadAgentOwners($messages);

        $reactions = $this->reactionsByMessage($messages, $viewer);
        $approvals = $messages->pluck('approval')->filter();
        (new EloquentCollection($approvals->all()))->loadMissing('requester:id,name');
        $approvalLinks = $this->buildAgentApprovalData->visibleLinks($approvals, $viewer);

        return array_values($messages
            ->map(function (ConversationMessage $message) use ($viewer, &$taskVisibility, $reactions, $approvalLinks): ConversationMessageData {
                $task = $message->task;

                if ($task !== null) {
                    $taskVisibility[$task->id] ??= $this->visibleTask->handle($viewer, $task) !== null;
                }

                $visibleTask = $task !== null && $taskVisibility[$task->id] ? $task : null;

                return ConversationMessageData::fromModel(
                    $message,
                    $viewer,
                    $visibleTask,
                    $reactions[$message->id] ?? [],
                    $message->approval !== null ? $this->buildAgentApprovalData->build($message->approval, $viewer, $visibleTask, $approvalLinks) : null,
                );
            })
            ->all());
    }

    /**
     * Load the agent behind each agent author, with its owner, so a message can say whose agent
     * wrote it. One query for the agents and one for their owners, whatever the number of messages,
     * and none for authors that have their agent loaded already.
     *
     * @param  Collection<int, ConversationMessage>  $messages
     */
    private function loadAgentOwners(Collection $messages): void
    {
        $agentAuthors = $messages
            ->map(fn (ConversationMessage $message): ?User => $message->author)
            ->filter(fn (?User $author): bool => $author !== null && $author->isAgent() && ! $author->relationLoaded('agent'))
            ->unique(fn (User $author): int => (int) $author->id)
            ->values();

        if ($agentAuthors->isEmpty()) {
            return;
        }

        (new EloquentCollection($agentAuthors->all()))->loadMissing([
            'agent' => fn ($agent) => $agent->withoutGlobalScope('stack')->withTrashed()->with('owner:id,name'),
        ]);
    }

    /**
     * The message with its author swapped for the same user among the conversation's loaded
     * participants, which has its agent and owner loaded already. An author who has left keeps
     * their own, and `loadAgentOwners()` loads their agent.
     */
    private function withParticipantAuthor(?ConversationMessage $message, Conversation $conversation): ?ConversationMessage
    {
        if ($message === null) {
            return null;
        }

        $author = $conversation->participants
            ->first(fn (ConversationParticipant $participant): bool => (int) $participant->user_id === (int) $message->user_id)
            ?->user;

        return $author !== null ? $message->setRelation('author', $author) : $message;
    }

    /**
     * The reactions to these messages, read in one query on the (message_id, user_id, emoji)
     * index, grouped per message and then per emoji in the order each emoji was first used.
     *
     * @param  Collection<int, ConversationMessage>  $messages
     * @return array<int, list<ConversationMessageReactionData>>
     */
    private function reactionsByMessage(Collection $messages, User $viewer): array
    {
        $messageIds = $messages->pluck('id')->all();

        if ($messageIds === []) {
            return [];
        }

        /** @var array<int, array<string, array{count: int, reacted_by_viewer: bool, names: list<string>}>> $grouped */
        $grouped = [];

        ConversationMessageReaction::query()
            ->join('users', 'users.id', '=', 'conversation_message_reactions.user_id')
            ->whereIn('conversation_message_reactions.message_id', $messageIds)
            ->orderBy('conversation_message_reactions.id')
            ->toBase()
            ->get([
                'conversation_message_reactions.message_id',
                'conversation_message_reactions.user_id',
                'conversation_message_reactions.emoji',
                'users.name',
            ])
            ->each(function (object $reaction) use (&$grouped, $viewer): void {
                $messageId = (int) $reaction->message_id;
                $emoji = (string) $reaction->emoji;
                $pill = $grouped[$messageId][$emoji] ?? ['count' => 0, 'reacted_by_viewer' => false, 'names' => []];

                $pill['count']++;
                $pill['reacted_by_viewer'] = $pill['reacted_by_viewer'] || (int) $reaction->user_id === (int) $viewer->id;

                if (count($pill['names']) < self::REACTION_NAMES_LIMIT) {
                    $pill['names'][] = (string) $reaction->name;
                }

                $grouped[$messageId][$emoji] = $pill;
            });

        return array_map(fn (array $pills): array => array_map(
            fn (string $emoji, array $pill): ConversationMessageReactionData => new ConversationMessageReactionData(
                emoji: $emoji,
                count: $pill['count'],
                reacted_by_viewer: $pill['reacted_by_viewer'],
                names: $pill['names'],
            ),
            array_map('strval', array_keys($pills)),
            array_values($pills),
        ), $grouped);
    }

    /**
     * @param  list<int>  $usableAgentUserIds
     * @param  list<int>  $visibleContainerIds  the conversations' containers the viewer can see
     */
    private function conversation(
        Conversation $conversation,
        User $viewer,
        ?ConversationMessageData $lastMessage,
        int $unreadCount,
        array $usableAgentUserIds,
        array $visibleContainerIds,
    ): ConversationData {
        $others = $this->otherParticipants($conversation, $viewer);
        $peopleCount = $conversation->peopleCount();
        $agentsStartOnTag = $conversation->agentsStartOnTag($peopleCount);
        $workingAgents = $this->workingAgents($conversation, $viewer);

        return new ConversationData(
            public_id: $conversation->public_id,
            kind: $conversation->kind,
            title: $conversation->title,
            visibility: $conversation->visibility,
            description: $conversation->description,
            participants: $others
                ->map(fn (ConversationParticipant $participant): ConversationParticipantData => ConversationParticipantData::fromModel(
                    $participant->user,
                    $viewer,
                    $conversation->created_by !== null ? (int) $conversation->created_by : null,
                ))
                ->all(),
            people_count: $peopleCount,
            last_message: $lastMessage,
            unread_count: $unreadCount,
            replies_start_agent: ! $agentsStartOnTag && $others->contains(
                fn (ConversationParticipant $participant): bool => in_array((int) $participant->user_id, $usableAgentUserIds, true),
            ),
            agents_start_on_tag: $agentsStartOnTag,
            can_manage: $conversation->isManageableBy($viewer),
            viewer_is_creator: $conversation->created_by !== null && (int) $conversation->created_by === (int) $viewer->id,
            tool_count: (int) ($conversation->tool_count ?? 0),
            agent_working: $workingAgents !== [],
            working_agents: $workingAgents,
            notifications: $conversation->participants
                ->first(fn (ConversationParticipant $participant): bool => (int) $participant->user_id === (int) $viewer->id)
                ->notifications ?? ConversationNotifications::All,
            container: $conversation->container !== null
                ? ContainerSummaryData::forViewer($conversation->container, $visibleContainerIds)
                : null,
            attached_task_count: (int) ($conversation->attached_task_count ?? 0),
            updated_at: $conversation->updated_at->toIso8601String(),
        );
    }

    /**
     * The containers of these conversations that the viewer can see, read in one query.
     *
     * @param  Collection<int, Conversation>  $conversations  with their `container` loaded
     * @return list<int>
     */
    private function visibleContainerIds(Collection $conversations, User $viewer): array
    {
        $containerIds = $conversations
            ->map(fn (Conversation $conversation): ?int => $conversation->container?->id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($containerIds === []) {
            return [];
        }

        return array_values(array_map('intval', $this->applyVisibleContainersScope
            ->handle(Container::query()->withoutGlobalScope('stack'), $viewer)
            ->whereKey($containerIds)
            ->pluck('id')
            ->all()));
    }

    /**
     * @return list<int>
     */
    private function usableAgentUserIds(User $viewer): array
    {
        return array_values(AiAgent::query()
            ->usableBy($viewer)
            ->pluck('user_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }
}
