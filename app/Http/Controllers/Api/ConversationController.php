<?php

namespace App\Http\Controllers\Api;

use App\Actions\Conversation\AddConversationAgent;
use App\Actions\Conversation\AddConversationMembers;
use App\Actions\Conversation\ConnectChannelTool;
use App\Actions\Conversation\CreateChannel;
use App\Actions\Conversation\Data\AddConversationAgentData;
use App\Actions\Conversation\Data\AddConversationMembersData;
use App\Actions\Conversation\Data\BrowseChannelData;
use App\Actions\Conversation\Data\ChannelData;
use App\Actions\Conversation\Data\ChannelToolData;
use App\Actions\Conversation\Data\ChatAgentData;
use App\Actions\Conversation\Data\ConnectChannelToolData;
use App\Actions\Conversation\Data\ConnectedChannelToolData;
use App\Actions\Conversation\Data\ConversationData;
use App\Actions\Conversation\Data\ConversationMessageData;
use App\Actions\Conversation\Data\ConversationPersonData;
use App\Actions\Conversation\Data\ConversationThreadData;
use App\Actions\Conversation\Data\DirectMessageData;
use App\Actions\Conversation\Data\EditConversationMessageData;
use App\Actions\Conversation\Data\ListChatsData;
use App\Actions\Conversation\Data\RenameChatData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\Data\ToggleMessageReactionData;
use App\Actions\Conversation\Data\UpdateChatTasksData;
use App\Actions\Conversation\DeleteConversationMessage;
use App\Actions\Conversation\EditConversationMessage;
use App\Actions\Conversation\GetConversation;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Actions\Conversation\JoinChannel;
use App\Actions\Conversation\LeaveChat;
use App\Actions\Conversation\ListChannelTools;
use App\Actions\Conversation\ListChatAgents;
use App\Actions\Conversation\ListChats;
use App\Actions\Conversation\ListConversations;
use App\Actions\Conversation\ListConversationTasks;
use App\Actions\Conversation\ListPublicChannels;
use App\Actions\Conversation\MarkConversationRead;
use App\Actions\Conversation\RemoveConversationAgent;
use App\Actions\Conversation\RemoveConversationMember;
use App\Actions\Conversation\RenameChat;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\RevokeChannelTool;
use App\Actions\Conversation\StartChat;
use App\Actions\Conversation\StartDirectMessage;
use App\Actions\Conversation\StartTasksChat;
use App\Actions\Conversation\ToggleMessageReaction;
use App\Actions\Conversation\UpdateChannel;
use App\Actions\Conversation\UpdateChatTasks;
use App\Actions\Task\CreateTaskFromMessage;
use App\Actions\Task\Data\CreateTaskData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Data\TaskSummaryData;
use App\Actions\Todo\CreateTodoFromMessage;
use App\Actions\Todo\Data\CreateTodoFromMessageData;
use App\Actions\Todo\Data\TodoData;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ConversationController extends Controller
{
    public function __construct(
        private readonly ListConversations $listConversations,
        private readonly ListChatAgents $listChatAgents,
        private readonly GetConversation $getConversation,
        private readonly ReplyToConversation $replyToConversation,
        private readonly MarkConversationRead $markConversationRead,
        private readonly StartChat $startChat,
        private readonly StartTasksChat $startTasksChat,
        private readonly RenameChat $renameChat,
        private readonly LeaveChat $leaveChat,
        private readonly BuildConversationData $buildConversationData,
        private readonly ToggleMessageReaction $toggleMessageReaction,
        private readonly EditConversationMessage $editConversationMessage,
        private readonly DeleteConversationMessage $deleteConversationMessage,
        private readonly CreateTodoFromMessage $createTodoFromMessage,
        private readonly CreateTaskFromMessage $createTaskFromMessage,
        private readonly ListConversationTasks $listConversationTasks,
        private readonly ListPublicChannels $listPublicChannels,
        private readonly StartDirectMessage $startDirectMessage,
        private readonly CreateChannel $createChannel,
        private readonly UpdateChannel $updateChannel,
        private readonly JoinChannel $joinChannel,
        private readonly AddConversationMembers $addConversationMembers,
        private readonly RemoveConversationMember $removeConversationMember,
        private readonly AddConversationAgent $addConversationAgent,
        private readonly RemoveConversationAgent $removeConversationAgent,
        private readonly ListChannelTools $listChannelTools,
        private readonly ConnectChannelTool $connectChannelTool,
        private readonly RevokeChannelTool $revokeChannelTool,
        private readonly ListChats $listChats,
        private readonly UpdateChatTasks $updateChatTasks,
    ) {}

    /**
     * Return the inbox, latest activity first.
     *
     * @return Collection<int, ConversationData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', Conversation::class);

        return $this->listConversations->handle($request->user());
    }

    /**
     * Every agent you can chat with, by name, with the run it is busy with and your direct
     * conversation with it.
     *
     * @return Collection<int, ChatAgentData>
     */
    public function chatAgents(Request $request): Collection
    {
        Gate::authorize('viewAny', Conversation::class);

        return $this->listChatAgents->handle($request->user());
    }

    /** Return one conversation with its latest messages, and mark it as read. */
    public function show(Conversation $conversation, Request $request): ConversationThreadData
    {
        Gate::authorize('view', $conversation);

        return $this->getConversation->handle($request->user(), $conversation);
    }

    /** Reply in a conversation. A reply to your own agent starts a run of it. */
    public function storeMessage(ReplyToConversationData $data, Conversation $conversation, Request $request): ConversationMessageData
    {
        Gate::authorize('reply', $conversation);

        return $this->replyToConversation->handle($request->user(), $conversation, $data);
    }

    /** Mark a conversation as read. */
    public function markRead(Conversation $conversation, Request $request): Response
    {
        Gate::authorize('view', $conversation);

        $this->markConversationRead->handle($request->user(), $conversation);

        return response()->noContent();
    }

    /**
     * Your chats, in one container (`container_public_id`) and with one agent
     * (`agent_public_id`) when given, latest activity first, those in containers too.
     *
     * @return Collection<int, ConversationData>
     */
    public function chats(ListChatsData $data, Request $request): Collection
    {
        Gate::authorize('viewAny', Conversation::class);

        return $this->listChats->handleData($request->user(), $data);
    }

    /**
     * Start a chat with one of your agents, in a container (`container_public_id`) and about
     * tasks (`task_public_ids`) when given. A first message starts the agent.
     */
    public function storeChat(StartChatData $data, Request $request): ConversationData
    {
        Gate::authorize('startChat', Conversation::class);

        return $this->buildConversationData->summaryOf($this->startChat->handle($request->user(), $data), $request->user());
    }

    /** Start a chat with one of your agents about tasks, and lists of tasks; the first message starts the agent. */
    public function storeTasksChat(StartTasksChatData $data, Request $request): ConversationData
    {
        Gate::authorize('startChat', Conversation::class);

        return $this->startTasksChat->handle($request->user(), $data);
    }

    /** Rename a chat. */
    public function update(RenameChatData $data, Conversation $conversation, Request $request): ConversationData
    {
        Gate::authorize('rename', $conversation);

        return $this->buildConversationData->summaryOf($this->renameChat->handle($request->user(), $conversation, $data), $request->user());
    }

    /** Leave a chat. The last person to leave deletes it. */
    public function destroy(Conversation $conversation, Request $request): Response
    {
        Gate::authorize('leave', $conversation);

        $this->leaveChat->handle($request->user(), $conversation);

        return response()->noContent();
    }

    /** Add your reaction with an emoji to a message, or take it away. Returns the message with its reactions. */
    public function react(ToggleMessageReactionData $data, Conversation $conversation, ConversationMessage $message, Request $request): ConversationMessageData
    {
        Gate::authorize('react', $this->inConversation($message, $conversation));

        return $this->buildConversationData->message(
            $this->toggleMessageReaction->handle($request->user(), $message, $data),
            $request->user(),
        );
    }

    /** Edit your own message. */
    public function updateMessage(EditConversationMessageData $data, Conversation $conversation, ConversationMessage $message, Request $request): ConversationMessageData
    {
        Gate::authorize('update', $this->inConversation($message, $conversation));

        return $this->buildConversationData->message(
            $this->editConversationMessage->handle($request->user(), $message, $data),
            $request->user(),
        );
    }

    /** Delete your own message. */
    public function destroyMessage(Conversation $conversation, ConversationMessage $message, Request $request): Response
    {
        Gate::authorize('delete', $this->inConversation($message, $conversation));

        $this->deleteConversationMessage->handle($request->user(), $message);

        return response()->noContent();
    }

    /** Make a personal todo or reminder from a message. */
    public function storeMessageTodo(CreateTodoFromMessageData $data, Conversation $conversation, ConversationMessage $message, Request $request): TodoData
    {
        Gate::authorize('create', Todo::class);
        Gate::authorize('createTodo', $this->inConversation($message, $conversation));

        return $this->createTodoFromMessage->handle($request->user(), $message->loadMissing('author'), $data);
    }

    /** Make a task from a message. The task links back to it for the people in the conversation. */
    public function storeMessageTask(CreateTaskData $data, Conversation $conversation, ConversationMessage $message, Request $request): TaskData
    {
        Gate::authorize('create', Task::class);
        Gate::authorize('createTask', $this->inConversation($message, $conversation));

        return $this->createTaskFromMessage->handle($request->user(), $message, $data);
    }

    /**
     * Add tasks to the chat you started, or take them away. Returns the tasks it is about now
     * that you can see.
     *
     * @return Collection<int, TaskSummaryData>
     */
    public function updateTasks(UpdateChatTasksData $data, Conversation $conversation, Request $request): Collection
    {
        Gate::authorize('updateTasks', $conversation);

        return $this->updateChatTasks->handle($request->user(), $conversation, $data);
    }

    /**
     * The latest tasks made from this conversation that you can see, newest first.
     *
     * @return Collection<int, TaskSummaryData>
     */
    public function tasks(Conversation $conversation, Request $request): Collection
    {
        Gate::authorize('view', $conversation);

        return $this->listConversationTasks->handle($request->user(), $conversation);
    }

    /**
     * Your direct conversation with another person in the stack, by `email`, or with one of your
     * own agents, by `agent_public_id`, created when needed. It lists once it has a message.
     */
    public function storeDirect(DirectMessageData $data, Request $request): ConversationData
    {
        Gate::authorize('startDirectMessage', Conversation::class);

        return $this->buildConversationData->summaryOf($this->startDirectMessage->handleData($request->user(), $data), $request->user());
    }

    /**
     * The public channels in your stack, by name.
     *
     * @return Collection<int, BrowseChannelData>
     */
    public function channels(Request $request): Collection
    {
        Gate::authorize('browseChannels', Conversation::class);

        return $this->listPublicChannels->handle($request->user());
    }

    /** Create a channel, with you in it. */
    public function storeChannel(ChannelData $data, Request $request): ConversationData
    {
        Gate::authorize('createChannel', Conversation::class);

        return $this->buildConversationData->summaryOf($this->createChannel->handle($request->user(), $data), $request->user());
    }

    /** Join a public channel in your stack. */
    public function joinChannel(string $channel, Request $request): ConversationData
    {
        Gate::authorize('browseChannels', Conversation::class);

        return $this->buildConversationData->summaryOf($this->joinChannel->handle($request->user(), $channel), $request->user());
    }

    /** Change a channel's name, description and visibility. */
    public function updateChannel(ChannelData $data, Conversation $conversation, Request $request): ConversationData
    {
        Gate::authorize('updateChannel', $conversation);

        return $this->buildConversationData->summaryOf($this->updateChannel->handle($request->user(), $conversation, $data), $request->user());
    }

    /** Add people from the stack to a chat or channel. */
    public function storeMembers(AddConversationMembersData $data, Conversation $conversation, Request $request): ConversationData
    {
        Gate::authorize('addMembers', $conversation);

        return $this->buildConversationData->summaryOf($this->addConversationMembers->handle($request->user(), $conversation, $data), $request->user());
    }

    /** Remove a person, and their agents, from a chat or channel. */
    public function destroyMember(ConversationPersonData $data, Conversation $conversation, Request $request): Response
    {
        Gate::authorize('removeMember', $conversation);

        $this->removeConversationMember->handle($request->user(), $conversation, $data);

        return response()->noContent();
    }

    /** Add one of your own agents to a chat or channel. */
    public function storeAgent(AddConversationAgentData $data, Conversation $conversation, Request $request): ConversationData
    {
        Gate::authorize('addAgent', $conversation);

        return $this->buildConversationData->summaryOf($this->addConversationAgent->handle($request->user(), $conversation, $data), $request->user());
    }

    /** Remove an agent from a chat or channel. */
    public function destroyAgent(Conversation $conversation, string $agent, Request $request): Response
    {
        $found = $this->removeConversationAgent->findAgent($conversation, $agent);

        Gate::authorize('removeAgent', [$conversation, $found]);

        $this->removeConversationAgent->handle($request->user(), $conversation, $found);

        return response()->noContent();
    }

    /**
     * The tools connected to a channel, newest first.
     *
     * @return Collection<int, ChannelToolData>
     */
    public function tools(Conversation $conversation, Request $request): Collection
    {
        Gate::authorize('manageTools', $conversation);

        return $this->listChannelTools->handle($conversation);
    }

    /** Connect a tool to a channel. The key and webhook URL are returned this once. */
    public function storeTool(ConnectChannelToolData $data, Conversation $conversation, Request $request): ConnectedChannelToolData
    {
        Gate::authorize('manageTools', $conversation);

        return $this->connectChannelTool->handle($request->user(), $conversation, $data);
    }

    /** Revoke a tool's key. Its messages stay. */
    public function destroyTool(Conversation $conversation, string $tool, Request $request): Response
    {
        Gate::authorize('manageTools', $conversation);

        $this->revokeChannelTool->handle($request->user(), $conversation, $tool);

        return response()->noContent();
    }

    /**
     * The message as part of the conversation its route is scoped to, for the policy and action.
     */
    private function inConversation(ConversationMessage $message, Conversation $conversation): ConversationMessage
    {
        return $message->setRelation('conversation', $conversation);
    }
}
