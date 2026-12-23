<?php

namespace App\Http\Controllers\Web;

use App\Actions\Agent\ListUsableAgents;
use App\Actions\AgentLane\ListAgentLaneRules;
use App\Actions\Container\ChangeContainerDefaultView;
use App\Actions\Container\CreateContainer;
use App\Actions\Container\Data\ChangeContainerDefaultViewData;
use App\Actions\Container\Data\ContainerSavedViewData;
use App\Actions\Container\Data\ContainerTaskFilterData;
use App\Actions\Container\Data\CreateContainerData;
use App\Actions\Container\Data\SyncContainerUsersData;
use App\Actions\Container\Data\UpdateContainerData;
use App\Actions\Container\DeleteContainer;
use App\Actions\Container\GetContainer;
use App\Actions\Container\GetProjectOverview;
use App\Actions\Container\ListContainerStatuses;
use App\Actions\Container\ListProjectActivity;
use App\Actions\Container\SyncContainerUsers;
use App\Actions\Container\UpdateContainer;
use App\Actions\ContainerBrief\GetContainerBrief;
use App\Actions\Conversation\Helpers\ConversationPageProps;
use App\Actions\Conversation\ListAttachedTasks;
use App\Actions\Conversation\ListContainerAgentChats;
use App\Actions\ProjectNote\ListProjectNotes;
use App\Actions\Repository\GetContainerRepository;
use App\Actions\Skill\ListSkills;
use App\Actions\Stack\ListStackUsers;
use App\Actions\StatusSet\Data\StatusData;
use App\Actions\Task\ListContainerStatusSummaries;
use App\Actions\Task\ListContainerTasks;
use App\Actions\Team\ListTeams;
use App\Enums\ContainerType;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\ContainerSavedView;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\DataCollection;

class ContainerController extends Controller
{
    /** How many notice board notes a project's overview shows. */
    private const int OVERVIEW_NOTES = 3;

    public function __construct(
        private readonly GetContainer $getContainer,
        private readonly ListAttachedTasks $listAttachedTasks,
        private readonly ListContainerAgentChats $listContainerAgentChats,
        private readonly ListContainerStatuses $listContainerStatuses,
        private readonly CreateContainer $createContainer,
        private readonly UpdateContainer $updateContainer,
        private readonly ChangeContainerDefaultView $changeContainerDefaultView,
        private readonly DeleteContainer $deleteContainer,
        private readonly SyncContainerUsers $syncContainerUsers,
        private readonly ListContainerTasks $listContainerTasks,
        private readonly ListContainerStatusSummaries $listContainerStatusSummaries,
        private readonly ListTeams $listTeams,
        private readonly ListStackUsers $listStackUsers,
        private readonly GetContainerBrief $getContainerBrief,
        private readonly GetContainerRepository $getContainerRepository,
        private readonly GetProjectOverview $getProjectOverview,
        private readonly ListUsableAgents $listUsableAgents,
        private readonly ConversationPageProps $conversationPageProps,
        private readonly ListProjectActivity $listProjectActivity,
        private readonly ListProjectNotes $listProjectNotes,
        private readonly ListAgentLaneRules $listAgentLaneRules,
        private readonly ListSkills $listSkills,
    ) {}

    /** Render container settings. */
    public function settings(Request $request, Container $container): Response
    {
        return $this->settingsPage($request, $container, 'containers/settings/index', includeStackUsers: true);
    }

    /** Render the container status set settings page. */
    public function settingsStatusSet(Request $request, Container $container): Response
    {
        return $this->settingsPage($request, $container, 'containers/settings/status-set');
    }

    /** Render the container repository settings page. */
    public function settingsRepository(Request $request, Container $container): Response
    {
        return $this->settingsPage($request, $container, 'containers/settings/repository', extraProps: [
            'container_repository' => fn () => $this->getContainerRepository->handle($container),
        ]);
    }

    /** Render how each agent works the container's board: the lanes it listens on and moves tasks into. */
    public function settingsAgents(Request $request, Container $container): Response
    {
        return $this->settingsPage($request, $container, 'containers/settings/agents', extraProps: [
            'lane_rules' => fn () => $this->listAgentLaneRules->handle($container),
        ]);
    }

    /** Render the skills every agent working in the container gets. */
    public function settingsSkills(Request $request, Container $container): Response
    {
        return $this->settingsPage($request, $container, 'containers/settings/skills', extraProps: [
            'skills' => fn () => $this->listSkills->forProject($container, $request->user()),
        ]);
    }

    /** Render the container delete page. */
    public function settingsDelete(Request $request, Container $container): Response
    {
        return $this->settingsPage($request, $container, 'containers/settings/delete');
    }

    /**
     * Return the statuses of the container's status set.
     *
     * @return DataCollection<int, StatusData>
     */
    public function statuses(Container $container): DataCollection
    {
        Gate::authorize('view', $container);

        return $this->listContainerStatuses->handle($container);
    }

    /**
     * Open a container: a project on its overview (how it's going, its brief
     * and what changed lately), a sprint or list on its tasks.
     */
    public function show(Container $container, Request $request): Response
    {
        if ($container->type !== ContainerType::Project) {
            return $this->tasks($container, $request);
        }

        Gate::authorize('view', $container);

        return Inertia::render('containers/overview', [
            'container' => fn () => $this->getContainer->handle($container),
            'overview' => fn () => $this->getProjectOverview->handle($container),
            'recent_activity' => fn () => $this->listProjectActivity->handle($container),
            'notes' => fn () => $this->listProjectNotes->handle($container, $request->user(), limit: self::OVERVIEW_NOTES),
            'container_brief' => fn () => $this->getContainerBrief->handle($request->user(), $container),
        ]);
    }

    /**
     * Render task board rows for a container. Without `?include_done=`, the container's own
     * default decides whether done tasks show. The agents the person can ask about tasks
     * (`agents`) and their chats with each agent here for the chat panel (`agent_chats`) load on
     * a partial reload that asks for them; the unread messages in their chats here, for the dot
     * on the panel's toggle (`chat_unread_count`), load after the page. With `?chat=` naming a
     * conversation they are in, such as the chat open in the panel, the page also gets that
     * conversation's thread, as the inbox does (`ConversationPageProps`), to show it beside the list.
     */
    public function tasks(Container $container, Request $request): Response
    {
        Gate::authorize('view', $container);

        $includeSubtasks = filter_var($request->query('include_subtasks', false), FILTER_VALIDATE_BOOLEAN);
        $includeDone = filter_var($request->query('include_done') ?? $container->show_done_by_default, FILTER_VALIDATE_BOOLEAN);
        $savedView = $this->savedViewFromQuery($container, $request->query('view'));
        $filters = $savedView !== null
            ? ContainerTaskFilterData::from($savedView->filters ?? [])
            : null;
        $tasks = null;
        $viewer = $request->user();
        $loadTasks = function () use (&$tasks, $container, $includeSubtasks, $includeDone, $filters, $viewer) {
            return $tasks ??= $this->listContainerTasks->handle($container, $viewer, $includeSubtasks, $includeDone, $filters);
        };

        return Inertia::render('containers/tasks', [
            'container' => fn () => $this->getContainer->handle($container),
            'tasks' => $loadTasks,
            'include_done' => $includeDone,
            'saved_view' => fn () => $savedView !== null
                ? ContainerSavedViewData::fromModel($savedView)
                : null,
            'teams' => fn () => $this->listTeams->handle($request->user()),
            'status_summaries' => fn () => $this->listContainerStatusSummaries->handle(
                $container,
                collect($loadTasks()->all()),
            ),
            // A project shows its brief on its overview instead.
            ...($container->type === ContainerType::Project ? [] : [
                'container_brief' => fn () => $this->getContainerBrief->handle($request->user(), $container),
            ]),
            'agents' => Inertia::optional(fn () => $this->listUsableAgents->handle($request->user())),
            'agent_chats' => Inertia::optional(fn () => $this->listContainerAgentChats->handle($request->user(), $container)),
            'chat_unread_count' => Inertia::defer(fn () => $this->listContainerAgentChats->unreadCount($request->user(), $container)),
            ...$this->chatProps($request),
        ]);
    }

    /**
     * The open chat's props, from `?chat=`, when the person is in that conversation, and the tasks
     * it is about that they can see now (`attached_tasks`), for its context chips.
     *
     * @return array<string, mixed>
     */
    private function chatProps(Request $request): array
    {
        $publicId = $request->query('chat');
        $chat = is_string($publicId) && $publicId !== ''
            ? Conversation::query()->where('public_id', $publicId)->withParticipant($request->user())->first()
            : null;

        if ($chat === null || ! Gate::allows('view', $chat)) {
            return [];
        }

        return [
            ...$this->conversationPageProps->handle($request, $chat, 'containers/tasks'),
            'attached_tasks' => fn () => $this->listAttachedTasks->handle($request->user(), $chat),
        ];
    }

    private function savedViewFromQuery(Container $container, mixed $publicId): ?ContainerSavedView
    {
        if (! is_string($publicId) || $publicId === '') {
            return null;
        }

        return $container->savedViews()->where('public_id', $publicId)->first();
    }

    /** Create a new container. */
    public function store(CreateContainerData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', Container::class);

        $this->createContainer->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Update a container. */
    public function update(UpdateContainerData $data, Container $container, Request $request): RedirectResponse
    {
        Gate::authorize('update', $container);

        $this->updateContainer->handle($container, $data, $request->user());

        return redirect()->back();
    }

    /** Set the default view (list or board) for a container. */
    public function changeDefaultView(ChangeContainerDefaultViewData $data, Container $container): RedirectResponse
    {
        Gate::authorize('update', $container);

        $this->changeContainerDefaultView->handle($container, $data);

        return redirect()->back();
    }

    /** Delete a container. */
    public function destroy(Container $container): RedirectResponse
    {
        Gate::authorize('delete', $container);

        $this->deleteContainer->handle($container);

        return redirect()->route('dashboard');
    }

    /** Sync users assigned to a container. */
    public function syncUsers(SyncContainerUsersData $data, Container $container, Request $request): RedirectResponse
    {
        Gate::authorize('syncUsers', $container);

        $this->syncContainerUsers->handle($container, $data, $request->user());

        return redirect()->back();
    }

    /**
     * @param  array<string, mixed>  $extraProps
     */
    private function settingsPage(Request $request, Container $container, string $page, bool $includeStackUsers = false, array $extraProps = []): Response
    {
        Gate::authorize('update', $container);

        return Inertia::render($page, [
            'container' => $this->getContainer->handle($container),
            'stack_users' => $includeStackUsers
                ? $this->listStackUsers->handle($request->user())
                : [],
            ...$extraProps,
        ]);
    }
}
