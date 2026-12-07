<?php

namespace App\Actions\Conversation;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Conversation\Data\RenameChatData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\Helpers\AddParticipants;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\FindVisibleChatTasks;
use App\Actions\Conversation\Helpers\GenerateConversationPublicId;
use App\Enums\ConversationKind;
use App\Mcp\Access\ToolAccess;
use App\Models\AiAgent;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StartChat
{
    /**
     * How long a title made from the first message is, before its ellipsis.
     */
    public const int TITLE_FROM_MESSAGE_LENGTH = 60;

    public function __construct(
        private readonly GenerateConversationPublicId $generateConversationPublicId,
        private readonly ReplyToConversation $replyToConversation,
        private readonly BroadcastConversationChange $broadcastConversationChange,
        private readonly AddParticipants $addParticipants,
        private readonly FindVisibleChatTasks $findVisibleChatTasks,
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * Start a chat between a person and one of their own usable agents, in a container (a
     * project, sprint or list) when one is given, or named by `container_public_id` among those
     * the person can see: the chat then belongs to it, and the agent can reach it. Its title is
     * the one given, else the first message shortened, else the agent's name. A first message is
     * posted as the person's reply, so the agent starts answering it straight away. The tasks it
     * is about, `$attachTaskIds` (which `StartTasksChat` checked the person can see) and those
     * named by `task_public_ids` (checked here), are attached before that, so the agent's run sees
     * them, up to `StartTasksChatData::MAX_TASKS` in all.
     *
     * @param  Container|null  $container  one the caller checked the person can see
     * @param  list<int>  $attachTaskIds
     *
     * @throws ValidationException when the agent is not one this person can use, the container
     *                             or a task is not visible to them, or there are too many tasks
     */
    public function handle(User $person, StartChatData $data, ?Container $container = null, array $attachTaskIds = []): Conversation
    {
        $agent = AiAgent::query()
            ->usableBy($person)
            ->where('public_id', $data->agent_public_id)
            ->first();

        if ($agent === null) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['The selected agent is not available.'],
            ]);
        }

        $container ??= $this->namedContainer($person, $data->container_public_id);
        $attachTaskIds = $this->taskIds($person, $data, $attachTaskIds);

        $conversation = DB::transaction(function () use ($person, $agent, $data, $container, $attachTaskIds): Conversation {
            $conversation = Conversation::create([
                'public_id' => $this->generateConversationPublicId->handle(),
                'stack_id' => $person->stack_id,
                'container_id' => $container?->id,
                'kind' => ConversationKind::Chat,
                'title' => $this->title($data, $agent),
                'created_by' => $person->id,
            ]);

            $this->addParticipants->insert($conversation, [(int) $person->id, (int) $agent->user_id]);

            if ($attachTaskIds !== []) {
                $conversation->attachedTasks()->attach($attachTaskIds);
            }

            return $conversation;
        });

        if ($data->body !== null) {
            $this->replyToConversation->handle($person, $conversation, new ReplyToConversationData($data->body));
        } else {
            $this->broadcastConversationChange->toPeople($conversation, [(int) $person->id]);
        }

        return $conversation;
    }

    /**
     * The container named by its public id, among those the person can see in their own stack.
     *
     * @throws ValidationException when it is not visible to them
     */
    private function namedContainer(User $person, ?string $publicId): ?Container
    {
        if ($publicId === null || $publicId === '') {
            return null;
        }

        $container = $this->applyVisibleContainersScope
            ->handle(Container::query()->withoutGlobalScope('stack'), ToolAccess::withinOwnStack($person))
            ->where('public_id', $publicId)
            ->first();

        if ($container === null) {
            throw ValidationException::withMessages(['container_public_id' => ['The selected container is not visible to you.']]);
        }

        return $container;
    }

    /**
     * The tasks to attach, those given first, without repeats.
     *
     * @param  list<int>  $attachTaskIds
     * @return list<int>
     *
     * @throws ValidationException when a named task is not visible to the person, or there are too many
     */
    private function taskIds(User $person, StartChatData $data, array $attachTaskIds): array
    {
        $named = $this->findVisibleChatTasks->handle($person, $data->task_public_ids)->modelKeys();
        $taskIds = array_values(array_unique(array_map('intval', [...$attachTaskIds, ...$named])));

        if (count($taskIds) > StartTasksChatData::MAX_TASKS) {
            throw ValidationException::withMessages([
                'task_public_ids' => ['A chat can be about at most '.StartTasksChatData::MAX_TASKS.' tasks.'],
            ]);
        }

        return $taskIds;
    }

    private function title(StartChatData $data, AiAgent $agent): string
    {
        if ($data->title !== null && trim($data->title) !== '') {
            return trim($data->title);
        }

        if ($data->body !== null && trim($data->body) !== '') {
            return Str::limit(Str::squish($data->body), self::TITLE_FROM_MESSAGE_LENGTH);
        }

        return Str::limit("Chat with {$agent->name}", RenameChatData::MAX_TITLE_LENGTH, '');
    }
}
