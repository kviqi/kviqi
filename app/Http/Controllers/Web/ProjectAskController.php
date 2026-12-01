<?php

namespace App\Http\Controllers\Web;

use App\Actions\Agent\ListUsableAgents;
use App\Actions\Container\GetContainer;
use App\Actions\Container\GetProjectAskChat;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Helpers\ConversationPageProps;
use App\Actions\Conversation\StartChat;
use App\Enums\ContainerType;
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
     * Render a project's Ask tab: the person's latest private chat with an agent about the
     * project (see `ConversationPageProps`), or, with none or with `?new=1`, a way to start one.
     * Sprints and lists have no tab, so they open on their tasks.
     */
    public function show(Container $container, Request $request, GetContainer $getContainer, GetProjectAskChat $getProjectAskChat, ListUsableAgents $listUsableAgents, ConversationPageProps $conversationPageProps): Response|RedirectResponse
    {
        Gate::authorize('view', $container);

        if ($container->type !== ContainerType::Project) {
            return redirect()->route('containers.show', $container);
        }

        $chat = $request->boolean('new') ? null : $getProjectAskChat->handle($container, $request->user());

        return Inertia::render('containers/ask', [
            'container' => fn () => $getContainer->handle($container),
            ...($chat !== null
                ? $conversationPageProps->handle($request, $chat, 'containers/ask')
                : ['agents' => fn () => $listUsableAgents->handle($request->user())]),
        ]);
    }

    /** Start a private chat with one of the person's agents about the project, with their question. */
    public function store(StartChatData $data, Container $container, Request $request, StartChat $startChat): RedirectResponse
    {
        Gate::authorize('view', $container);
        Gate::authorize('startChat', Conversation::class);
        abort_unless($container->type === ContainerType::Project, 404);

        $startChat->handle($request->user(), $data, $container);

        return redirect()->route('containers.ask.show', $container);
    }
}
