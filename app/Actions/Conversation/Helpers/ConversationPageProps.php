<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\Agent\ListUsableAgents;
use App\Actions\Conversation\GetConversation;
use App\Actions\Conversation\ListChannelTools;
use App\Actions\Conversation\ListConversationTasks;
use App\Actions\Conversation\ListMessageablePeople;
use App\Actions\Conversation\ListQuickReactions;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Support\Header;

/**
 * The props a page needs to show one conversation's thread: the inbox, and a project's Chat tab.
 *
 * A full visit, or a reload of both `conversation` and `messages`, opens it: it is marked read and
 * its thread built up front, since shared props such as the unread count resolve before page props
 * and must see it read. A reload of only `messages`, for a reaction or an edit, reads them without
 * marking anything read, and a reload of `conversation` without `messages` builds only its summary.
 * `conversation_tasks`, the details panel's "Tasks from this chat", comes with every visit and
 * reloads on its own. `people` and a channel's connected `tools` load only on a partial reload that
 * asks for them; `tools` is null for anyone who may not manage them.
 */
class ConversationPageProps
{
    public function __construct(
        private readonly GetConversation $getConversation,
        private readonly BuildConversationData $buildConversationData,
        private readonly ListConversationTasks $listConversationTasks,
        private readonly ListUsableAgents $listUsableAgents,
        private readonly ListQuickReactions $listQuickReactions,
        private readonly ListMessageablePeople $listMessageablePeople,
        private readonly ListChannelTools $listChannelTools,
    ) {}

    /**
     * @param  string  $component  the page rendering them, which a partial reload names
     * @return array<string, mixed>
     */
    public function handle(Request $request, Conversation $conversation, string $component): array
    {
        $viewer = $request->user();
        $thread = $this->requestsProp($request, $component, 'conversation') && $this->requestsProp($request, $component, 'messages')
            ? $this->getConversation->handle($viewer, $conversation)
            : null;

        return [
            'conversation' => fn () => $thread->conversation ?? $this->buildConversationData->summaryOf($conversation, $viewer),
            'messages' => fn () => $thread->messages ?? $this->getConversation->latestMessages($viewer, $conversation),
            'conversation_tasks' => fn () => $this->listConversationTasks->handle($viewer, $conversation),
            'agents' => Inertia::once(fn () => $this->listUsableAgents->handle($viewer)),
            'quick_reactions' => Inertia::once(fn () => $this->listQuickReactions->handle($viewer)),
            'people' => Inertia::optional(fn () => $this->listMessageablePeople->handle($viewer)),
            'tools' => Inertia::optional(fn () => Gate::allows('manageTools', $conversation)
                ? $this->listChannelTools->handle($conversation)
                : null),
        ];
    }

    private function requestsProp(Request $request, string $component, string $prop): bool
    {
        if ($request->header(Header::PARTIAL_COMPONENT) !== $component) {
            return true;
        }

        $only = array_filter(explode(',', (string) $request->header(Header::PARTIAL_ONLY, '')));
        $except = array_filter(explode(',', (string) $request->header(Header::PARTIAL_EXCEPT, '')));

        return ($only === [] || in_array($prop, $only, true))
            && ! in_array($prop, $except, true);
    }
}
