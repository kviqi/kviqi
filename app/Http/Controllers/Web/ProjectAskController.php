<?php

namespace App\Http\Controllers\Web;

use App\Actions\Agent\ListUsableAgents;
use App\Actions\Container\GetContainer;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Helpers\ConversationPageProps;
use App\Actions\Conversation\ListAttachedTasks;
use App\Actions\Conversation\ListChats;
use App\Actions\Conversation\StartChat;
use App\Enums\ContainerType;
use App\Enums\ConversationKind;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectAskController extends Controller
{
    /**
     * Render a project's Ask tab: the person's chats with agents in the project, newest first
     * (`chats`), and the agents they can start one with (`agents`). With `?chat=` naming one of
     * those chats, the page also gets its thread (see `ConversationPageProps`) and the tasks it is
     * about that they can see (`attached_tasks`), for its context chips. Sprints and lists have no
     * tab, so they open on their tasks.
     */
    public function show(Container $container, Request $request, GetContainer $getContainer, ListChats $listChats, ListUsableAgents $listUsableAgents, ListAttachedTasks $listAttachedTasks, ConversationPageProps $conversationPageProps): Response|RedirectResponse
    {
        Gate::authorize('view', $container);

        if ($container->type !== ContainerType::Project) {
            return redirect()->route('containers.show', $container);
        }

        $chat = $this->openChat($container, $request);

        return Inertia::render('containers/ask', [
            'container' => fn () => $getContainer->handle($container),
            'chats' => fn () => $listChats->handle($request->user(), $container),
            ...($chat !== null
                ? [
                    ...$conversationPageProps->handle($request, $chat, 'containers/ask'),
                    'attached_tasks' => fn () => $listAttachedTasks->handle($request->user(), $chat),
                ]
                : ['agents' => fn () => $listUsableAgents->handle($request->user())]),
        ]);
    }

    /**
     * Start a private chat with one of the person's agents in the project, optionally about tasks
     * and with their question, and open it.
     */
    public function store(StartChatData $data, Container $container, Request $request, StartChat $startChat): RedirectResponse
    {
        Gate::authorize('view', $container);
        Gate::authorize('startChat', Conversation::class);
        abort_unless($container->type === ContainerType::Project, 404);

        $chat = $startChat->handle($request->user(), $data, $container);

        return redirect()->route('containers.ask.show', ['container' => $container, 'chat' => $chat->public_id]);
    }

    /**
     * The chat `?chat=` names, when it is one of the person's chats in the project.
     */
    private function openChat(Container $container, Request $request): ?Conversation
    {
        $publicId = $request->query('chat');

        if (! is_string($publicId) || $publicId === '') {
            return null;
        }

        $chat = Conversation::query()
            ->where('public_id', $publicId)
            ->where('container_id', $container->id)
            ->where('kind', ConversationKind::Chat->value)
            ->withParticipant($request->user())
            ->first();

        return $chat !== null && Gate::allows('view', $chat) ? $chat : null;
    }
}
