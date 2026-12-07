<?php

namespace App\Http\Controllers\Web;

use App\Actions\Agent\ListUsableAgents;
use App\Actions\Conversation\AddConversationAgent;
use App\Actions\Conversation\AddConversationMembers;
use App\Actions\Conversation\ConnectChannelTool;
use App\Actions\Conversation\CreateChannel;
use App\Actions\Conversation\Data\AddConversationAgentData;
use App\Actions\Conversation\Data\AddConversationMembersData;
use App\Actions\Conversation\Data\ChannelData;
use App\Actions\Conversation\Data\ConnectChannelToolData;
use App\Actions\Conversation\Data\ConversationData;
use App\Actions\Conversation\Data\ConversationPersonData;
use App\Actions\Conversation\Data\DirectMessageData;
use App\Actions\Conversation\Data\EditConversationMessageData;
use App\Actions\Conversation\Data\RenameChatData;
use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\Data\SetConversationNotificationsData;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\Data\ToggleMessageReactionData;
use App\Actions\Conversation\Data\UpdateChatTasksData;
use App\Actions\Conversation\DeleteConversationMessage;
use App\Actions\Conversation\EditConversationMessage;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Actions\Conversation\Helpers\ConversationPageProps;
use App\Actions\Conversation\JoinChannel;
use App\Actions\Conversation\LeaveChat;
use App\Actions\Conversation\ListChatAgents;
use App\Actions\Conversation\ListChats;
use App\Actions\Conversation\ListConversationAgentRuns;
use App\Actions\Conversation\ListConversations;
use App\Actions\Conversation\ListMessageablePeople;
use App\Actions\Conversation\ListPublicChannels;
use App\Actions\Conversation\MarkConversationRead;
use App\Actions\Conversation\RemoveConversationAgent;
use App\Actions\Conversation\RemoveConversationMember;
use App\Actions\Conversation\RenameChat;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\Conversation\RevokeChannelTool;
use App\Actions\Conversation\SetConversationNotifications;
use App\Actions\Conversation\StartChat;
use App\Actions\Conversation\StartDirectMessage;
use App\Actions\Conversation\StartTasksChat;
use App\Actions\Conversation\ToggleMessageReaction;
use App\Actions\Conversation\UpdateChannel;
use App\Actions\Conversation\UpdateChatTasks;
use App\Actions\Task\CreateTaskFromMessage;
use App\Actions\Task\Data\CreateTaskData;
use App\Actions\Task\Data\TaskSummaryData;
use App\Actions\Todo\CreateTodoFromMessage;
use App\Actions\Todo\Data\CreateTodoFromMessageData;
use App\Enums\ConversationKind;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\Todo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ConversationController extends Controller
{
    public function __construct(
        private readonly ListConversations $listConversations,
        private readonly ReplyToConversation $replyToConversation,
        private readonly MarkConversationRead $markConversationRead,
        private readonly SetConversationNotifications $setConversationNotifications,
        private readonly StartChat $startChat,
        private readonly StartTasksChat $startTasksChat,
        private readonly RenameChat $renameChat,
        private readonly LeaveChat $leaveChat,
        private readonly ListUsableAgents $listUsableAgents,
        private readonly ToggleMessageReaction $toggleMessageReaction,
        private readonly EditConversationMessage $editConversationMessage,
        private readonly DeleteConversationMessage $deleteConversationMessage,
        private readonly CreateTodoFromMessage $createTodoFromMessage,
        private readonly CreateTaskFromMessage $createTaskFromMessage,
        private readonly ListMessageablePeople $listMessageablePeople,
        private readonly ListPublicChannels $listPublicChannels,
        private readonly StartDirectMessage $startDirectMessage,
        private readonly CreateChannel $createChannel,
        private readonly UpdateChannel $updateChannel,
        private readonly JoinChannel $joinChannel,
        private readonly AddConversationMembers $addConversationMembers,
        private readonly RemoveConversationMember $removeConversationMember,
        private readonly AddConversationAgent $addConversationAgent,
        private readonly RemoveConversationAgent $removeConversationAgent,
        private readonly ConnectChannelTool $connectChannelTool,
        private readonly RevokeChannelTool $revokeChannelTool,
        private readonly ConversationPageProps $conversationPageProps,
        private readonly ListChatAgents $listChatAgents,
        private readonly ListConversationAgentRuns $listConversationAgentRuns,
        private readonly ListChats $listChats,
        private readonly UpdateChatTasks $updateChatTasks,
        private readonly BuildConversationData $buildConversationData,
    ) {}

    /**
     * Render the inbox, with the agents the person can start a chat with (`agents`), and the ones
     * the sidebar lists with what each is busy with (`chat_agents`). The other people in the
     * stack (`people`, for "New message" and adding people) and the public channels to browse
     * (`browse_channels`) load only on a partial reload that asks for them.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Conversation::class);

        return Inertia::render('inbox/index', [
            'conversations' => $this->listConversations->handle($request->user()),
            'chat_agents' => fn () => $this->listChatAgents->handle($request->user()),
            'agents' => Inertia::once(fn () => $this->listUsableAgents->handle($request->user())),
            'people' => Inertia::optional(fn () => $this->listMessageablePeople->handle($request->user())),
            'browse_channels' => Inertia::optional(fn () => $this->listPublicChannels->handle($request->user())),
        ]);
    }

    /**
     * Render one conversation beside the inbox (see `ConversationPageProps`). A link to one message
     * adds `?message={public_id}`, and the page scrolls to it when it is among the latest
     * `GetConversation::MESSAGE_LIMIT` messages it shows. In a direct conversation with an agent,
     * `agent_runs` is that agent's latest runs, and `agent_chats` the person's chats with it,
     * those in containers too, both loaded after the page. `browse_channels` loads only on a
     * partial reload that asks for it.
     */
    public function show(Conversation $conversation, Request $request): Response
    {
        Gate::authorize('view', $conversation);

        return Inertia::render('inbox/show', [
            ...$this->conversationPageProps->handle($request, $conversation, 'inbox/show'),
            'conversations' => fn () => $this->listConversations->handle($request->user()),
            'chat_agents' => fn () => $this->listChatAgents->handle($request->user()),
            'agent_runs' => $conversation->kind === ConversationKind::Direct
                ? Inertia::defer(fn () => $this->listConversationAgentRuns->handle($request->user(), $conversation))
                : [],
            'agent_chats' => $conversation->kind === ConversationKind::Direct
                ? Inertia::defer(fn () => $this->listChats->withAgentOf($request->user(), $conversation))
                : [],
            'browse_channels' => Inertia::optional(fn () => $this->listPublicChannels->handle($request->user())),
        ]);
    }

    /**
     * Open your direct conversation with another person in the stack, by `email`, or with one of
     * your own agents, by `agent_public_id`, creating it when needed.
     */
    public function storeDirect(DirectMessageData $data, Request $request): RedirectResponse
    {
        Gate::authorize('startDirectMessage', Conversation::class);

        $conversation = $this->startDirectMessage->handleData($request->user(), $data);

        return redirect()->route('inbox.show', $conversation->public_id);
    }

    /** Create a channel, and open it. */
    public function storeChannel(ChannelData $data, Request $request): RedirectResponse
    {
        Gate::authorize('createChannel', Conversation::class);

        $channel = $this->createChannel->handle($request->user(), $data);

        return redirect()->route('inbox.show', $channel->public_id);
    }

    /** Change a channel's name, description and visibility. */
    public function updateChannel(ChannelData $data, Conversation $conversation, Request $request): RedirectResponse
    {
        Gate::authorize('updateChannel', $conversation);

        $this->updateChannel->handle($request->user(), $conversation, $data);

        return redirect()->back();
    }

    /** Join a public channel in your stack, and open it. */
    public function joinChannel(string $channel, Request $request): RedirectResponse
    {
        Gate::authorize('browseChannels', Conversation::class);

        $joined = $this->joinChannel->handle($request->user(), $channel);

        return redirect()->route('inbox.show', $joined->public_id);
    }

    /** Add people from the stack to a chat or channel. */
    public function storeMembers(AddConversationMembersData $data, Conversation $conversation, Request $request): RedirectResponse
    {
        Gate::authorize('addMembers', $conversation);

        $this->addConversationMembers->handle($request->user(), $conversation, $data);

        return redirect()->back();
    }

    /** Remove a person, and their agents, from a chat or channel. */
    public function destroyMember(ConversationPersonData $data, Conversation $conversation, Request $request): RedirectResponse
    {
        Gate::authorize('removeMember', $conversation);

        $this->removeConversationMember->handle($request->user(), $conversation, $data);

        return redirect()->back();
    }

    /** Add one of your own agents to a chat or channel. */
    public function storeAgent(AddConversationAgentData $data, Conversation $conversation, Request $request): RedirectResponse
    {
        Gate::authorize('addAgent', $conversation);

        $this->addConversationAgent->handle($request->user(), $conversation, $data);

        return redirect()->back();
    }

    /** Remove an agent from a chat or channel. */
    public function destroyAgent(Conversation $conversation, string $agent, Request $request): RedirectResponse
    {
        $found = $this->removeConversationAgent->findAgent($conversation, $agent);

        Gate::authorize('removeAgent', [$conversation, $found]);

        $this->removeConversationAgent->handle($request->user(), $conversation, $found);

        return redirect()->back();
    }

    /**
     * Connect a tool to a channel. Its key and webhook URL are flashed as `created_tool` this
     * once, the way a new API token is shown once.
     */
    public function storeTool(ConnectChannelToolData $data, Conversation $conversation, Request $request): RedirectResponse
    {
        Gate::authorize('manageTools', $conversation);

        Inertia::flash('created_tool', $this->connectChannelTool->handle($request->user(), $conversation, $data)->toArray());

        return redirect()->back();
    }

    /** Revoke a tool's key. Its messages stay. */
    public function destroyTool(Conversation $conversation, string $tool, Request $request): RedirectResponse
    {
        Gate::authorize('manageTools', $conversation);

        $this->revokeChannelTool->handle($request->user(), $conversation, $tool);

        return redirect()->back();
    }

    /** Start a chat with one of your agents, and open it. A first message starts the agent. */
    public function storeChat(StartChatData $data, Request $request): RedirectResponse
    {
        Gate::authorize('startChat', Conversation::class);

        $chat = $this->startChat->handle($request->user(), $data);

        return redirect()->route('inbox.show', $chat->public_id);
    }

    /**
     * Start a chat with one of your agents in a container (a project, sprint or list), optionally
     * about tasks and with a first message, which starts the agent, and return it, so the
     * container's chat panel can open it.
     */
    public function storeContainerChat(StartChatData $data, Container $container, Request $request): ConversationData
    {
        Gate::authorize('view', $container);
        Gate::authorize('startChat', Conversation::class);

        return $this->buildConversationData->summaryOf($this->startChat->handle($request->user(), $data, $container), $request->user());
    }

    /**
     * Add tasks to the chat you started, or take them away, and return the tasks it is about now.
     *
     * @return Collection<int, TaskSummaryData>
     */
    public function updateTasks(UpdateChatTasksData $data, Conversation $conversation, Request $request): Collection
    {
        Gate::authorize('updateTasks', $conversation);

        return $this->updateChatTasks->handle($request->user(), $conversation, $data);
    }

    /**
     * Start a chat with one of your agents about tasks (and lists of tasks) you picked, such as
     * from a task list's selection, and return it, so the page can open it beside the list.
     * The first message starts the agent.
     */
    public function storeTasksChat(StartTasksChatData $data, Request $request): ConversationData
    {
        Gate::authorize('startChat', Conversation::class);

        return $this->startTasksChat->handle($request->user(), $data);
    }

    /** Rename a chat. */
    public function update(RenameChatData $data, Conversation $conversation, Request $request): RedirectResponse
    {
        Gate::authorize('rename', $conversation);

        $this->renameChat->handle($request->user(), $conversation, $data);

        return redirect()->back();
    }

    /** Leave a chat, and go back to the inbox. The last person to leave deletes it. */
    public function destroy(Conversation $conversation, Request $request): RedirectResponse
    {
        Gate::authorize('leave', $conversation);

        $this->leaveChat->handle($request->user(), $conversation);

        return redirect()->route('inbox.index');
    }

    /** Reply in a conversation. A reply to your own agent starts a run of it. */
    public function storeMessage(ReplyToConversationData $data, Conversation $conversation, Request $request): RedirectResponse
    {
        Gate::authorize('reply', $conversation);

        $this->replyToConversation->handle($request->user(), $conversation, $data);

        return redirect()->back();
    }

    /** Add your reaction with an emoji to a message, or take it away. */
    public function react(ToggleMessageReactionData $data, Conversation $conversation, ConversationMessage $message, Request $request): RedirectResponse
    {
        Gate::authorize('react', $this->inConversation($message, $conversation));

        $this->toggleMessageReaction->handle($request->user(), $message, $data);

        return redirect()->back();
    }

    /** Edit your own message. */
    public function updateMessage(EditConversationMessageData $data, Conversation $conversation, ConversationMessage $message, Request $request): RedirectResponse
    {
        Gate::authorize('update', $this->inConversation($message, $conversation));

        $this->editConversationMessage->handle($request->user(), $message, $data);

        return redirect()->back();
    }

    /** Delete your own message. */
    public function destroyMessage(Conversation $conversation, ConversationMessage $message, Request $request): RedirectResponse
    {
        Gate::authorize('delete', $this->inConversation($message, $conversation));

        $this->deleteConversationMessage->handle($request->user(), $message);

        return redirect()->back();
    }

    /** Make a personal todo or reminder from a message. */
    public function storeMessageTodo(CreateTodoFromMessageData $data, Conversation $conversation, ConversationMessage $message, Request $request): RedirectResponse
    {
        Gate::authorize('create', Todo::class);
        Gate::authorize('createTodo', $this->inConversation($message, $conversation));

        $this->createTodoFromMessage->handle($request->user(), $message->loadMissing('author'), $data);

        return redirect()->back();
    }

    /** Make a task from a message, and toast a link to it. */
    public function storeMessageTask(CreateTaskData $data, Conversation $conversation, ConversationMessage $message, Request $request): RedirectResponse
    {
        Gate::authorize('create', Task::class);
        Gate::authorize('createTask', $this->inConversation($message, $conversation));

        $task = $this->createTaskFromMessage->handle($request->user(), $message, $data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Task created: :title.', ['title' => $task->title]),
            'action' => ['label' => __('Open task'), 'url' => route('tasks.show', $task->public_id, absolute: false)],
        ]);

        return redirect()->back();
    }

    /** Choose which new messages in the conversation pop up for you. */
    public function updateNotifications(Conversation $conversation, SetConversationNotificationsData $data, Request $request): RedirectResponse
    {
        Gate::authorize('view', $conversation);

        $this->setConversationNotifications->handle($request->user(), $conversation, $data);

        return redirect()->back();
    }

    /** Mark a conversation as read, for messages that arrive while it is open. Returns no page, so it stays cheap. */
    public function markRead(Conversation $conversation, Request $request): HttpResponse
    {
        Gate::authorize('view', $conversation);

        $this->markConversationRead->handle($request->user(), $conversation);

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
