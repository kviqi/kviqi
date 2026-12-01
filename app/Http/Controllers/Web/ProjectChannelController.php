<?php

namespace App\Http\Controllers\Web;

use App\Actions\Container\CreateProjectChannel;
use App\Actions\Container\Data\LinkProjectChannelData;
use App\Actions\Container\Data\ProjectChannelData;
use App\Actions\Container\GetContainer;
use App\Actions\Container\GetProjectChannel;
use App\Actions\Container\LinkProjectChannel;
use App\Actions\Container\ListLinkableChannels;
use App\Actions\Container\UnlinkProjectChannel;
use App\Actions\Conversation\Data\ChannelData;
use App\Actions\Conversation\Helpers\ConversationPageProps;
use App\Actions\Conversation\JoinChannel;
use App\Enums\ContainerType;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectChannelController extends Controller
{
    public function __construct(
        private readonly GetProjectChannel $getProjectChannel,
    ) {}

    /**
     * Render a project's Chat tab: its channel's thread for someone in it (see
     * `ConversationPageProps`), the channel alone for someone who is not, or the channels the
     * viewer could put here while it has none. Sprints and lists have no tab, so they open on
     * their tasks.
     */
    public function show(Container $container, Request $request, GetContainer $getContainer, ListLinkableChannels $listLinkableChannels, ConversationPageProps $conversationPageProps): Response|RedirectResponse
    {
        Gate::authorize('view', $container);

        if ($container->type !== ContainerType::Project) {
            return redirect()->route('containers.show', $container);
        }

        $channel = $this->getProjectChannel->handle($container);
        $isMember = $channel?->hasParticipant($request->user()) ?? false;

        return Inertia::render('containers/chat', [
            'container' => fn () => $getContainer->handle($container),
            'channel' => $channel === null ? null : ProjectChannelData::fromModel($channel, $isMember),
            ...match (true) {
                $channel === null => ['linkable_channels' => fn () => $listLinkableChannels->handle($request->user())],
                $isMember => $conversationPageProps->handle($request, $channel, 'containers/chat'),
                default => [],
            },
        ]);
    }

    /** Create a channel for the project, with its people in it. */
    public function store(ChannelData $data, Container $container, Request $request, CreateProjectChannel $createProjectChannel): RedirectResponse
    {
        $this->authorizeProject($container);

        $createProjectChannel->handle($request->user(), $container, $data);

        return redirect()->route('containers.channel.show', $container);
    }

    /** Show a channel the person is in on the project's Chat tab. */
    public function update(LinkProjectChannelData $data, Container $container, Request $request, LinkProjectChannel $linkProjectChannel): RedirectResponse
    {
        $this->authorizeProject($container);

        $linkProjectChannel->handle($request->user(), $container, $data);

        return redirect()->route('containers.channel.show', $container);
    }

    /** Join the project's public channel, and stay on its Chat tab. */
    public function join(Container $container, Request $request, JoinChannel $joinChannel): RedirectResponse
    {
        Gate::authorize('view', $container);
        Gate::authorize('browseChannels', Conversation::class);

        $channel = $this->getProjectChannel->handle($container);
        abort_if($channel === null, 404);

        $joinChannel->handle($request->user(), $channel->public_id);

        return redirect()->route('containers.channel.show', $container);
    }

    /** Take the channel off the project. The channel stays. */
    public function destroy(Container $container, UnlinkProjectChannel $unlinkProjectChannel): RedirectResponse
    {
        $this->authorizeProject($container);

        $unlinkProjectChannel->handle($container);

        return redirect()->route('containers.channel.show', $container);
    }

    private function authorizeProject(Container $container): void
    {
        Gate::authorize('view', $container);
        Gate::authorize('update', $container);
        abort_unless($container->type === ContainerType::Project, 404);
    }
}
