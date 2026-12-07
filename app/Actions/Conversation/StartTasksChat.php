<?php

namespace App\Actions\Conversation;

use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Actions\Conversation\Data\ConversationData;
use App\Actions\Conversation\Data\RenameChatData;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\Data\StartTasksChatData;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Actions\Conversation\Helpers\FindVisibleChatTasks;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Enums\ContainerType;
use App\Enums\StatusType;
use App\Mcp\Access\ToolAccess;
use App\Models\Container;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * "Ask an agent about these tasks": a private chat with one of the person's agents, like
 * `StartChat`, about tasks they picked and the open top-level tasks of whole containers, up to
 * `StartTasksChatData::MAX_TASKS` in all, in that order. Only tasks and containers the person can
 * see in their own stack count, even for a platform admin (`ToolAccess::withinOwnStack()`). The tasks are attached to the chat, so the agent's runs there see them and may reach and
 * change them. When every task is in one project, the chat belongs to it, so it shows on its Ask tab.
 */
class StartTasksChat
{
    public function __construct(
        private readonly StartChat $startChat,
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
        private readonly BuildConversationData $buildConversationData,
        private readonly FindVisibleChatTasks $findVisibleChatTasks,
    ) {}

    /**
     * The title is the one given, else "3 tasks in Website" when the tasks share a container,
     * else "3 tasks". The first message starts the agent answering.
     *
     * @throws ValidationException when no visible task is left, a named one is not visible, or the
     *                             agent is not one this person can use
     */
    public function handle(User $person, StartTasksChatData $data): ConversationData
    {
        $viewer = ToolAccess::withinOwnStack($person);
        $tasks = $this->tasks($viewer, $data);

        if ($tasks->isEmpty()) {
            throw ValidationException::withMessages(['task_public_ids' => ['Pick at least one task you can see.']]);
        }

        $shared = $this->sharedContainer($viewer, $tasks);
        $chatData = new StartChatData(
            agent_public_id: $data->agent_public_id,
            title: $data->title !== null && trim($data->title) !== '' ? $data->title : $this->title($tasks->count(), $shared),
            body: $data->body,
        );

        $conversation = $this->startChat->handle(
            $person,
            $chatData,
            $shared?->type === ContainerType::Project ? $shared : null,
            array_values(array_map('intval', $tasks->modelKeys())),
        );

        return $this->buildConversationData->summaryOf($conversation, $person);
    }

    /**
     * The tasks named, in the order given, then each container's open top-level tasks in their
     * list order, without repeats, up to the cap.
     *
     * @return Collection<int, Task>
     *
     * @throws ValidationException when a named task or container is not visible to the person
     */
    private function tasks(User $viewer, StartTasksChatData $data): Collection
    {
        $tasks = $this->findVisibleChatTasks->handle($viewer, $data->task_public_ids)->keyBy('id');

        foreach ($this->containers($viewer, $data->container_public_ids) as $container) {
            $room = StartTasksChatData::MAX_TASKS - $tasks->count();

            if ($room <= 0) {
                break;
            }

            $this->openTopLevelTasks($viewer, $container)
                ->whereNotIn('tasks.id', $tasks->keys()->all())
                ->limit($room)
                ->get()
                ->each(fn (Task $task) => $tasks->put($task->id, $task));
        }

        $tasks = new Collection($tasks->values()->all());
        $tasks->load(['container', 'secondaryPlacements.container']);

        return $tasks;
    }

    /**
     * @param  list<string>  $publicIds
     * @return Collection<int, Container>
     *
     * @throws ValidationException when one is not visible to the person
     */
    private function containers(User $viewer, array $publicIds): Collection
    {
        $publicIds = array_values(array_unique($publicIds));

        if ($publicIds === []) {
            return new Collection;
        }

        $containers = $this->visibleContainers($viewer)->whereIn('public_id', $publicIds)->get();

        if ($containers->count() !== count($publicIds)) {
            throw ValidationException::withMessages(['container_public_ids' => ['One or more lists are not visible to you.']]);
        }

        return $containers->sortBy(fn (Container $container): int|false => array_search($container->public_id, $publicIds, true))->values();
    }

    /**
     * The containers the viewer can see.
     *
     * @return Builder<Container>
     */
    private function visibleContainers(User $viewer): Builder
    {
        return $this->applyVisibleContainersScope->handle(Container::query()->withoutGlobalScope('stack'), $viewer);
    }

    /**
     * Top-level tasks shown in the container, by their main status there or their placement's,
     * that are not done.
     *
     * @return Builder<Task>
     */
    private function openTopLevelTasks(User $viewer, Container $container): Builder
    {
        $notDone = fn (Builder $status) => $status->where('type', '!=', StatusType::Done->value);

        return $this->applyVisibleTasksScope->handle(Task::query(), $viewer)
            ->whereNull('tasks.parent_task_id')
            ->where(fn (Builder $inContainer) => $inContainer
                ->where(fn (Builder $main) => $main->where('tasks.container_id', $container->id)->whereHas('status', $notDone))
                ->orWhereHas('secondaryPlacements', fn (Builder $placement) => $placement
                    ->where('container_id', $container->id)
                    ->whereHas('status', $notDone)))
            ->orderBy('tasks.sort_order')
            ->orderBy('tasks.id');
    }

    /**
     * The container every task is in, as its main container or a placement, among those the
     * person can see: a project when there is one, else the first task's main container when
     * they all share it, else none.
     *
     * @param  Collection<int, Task>  $tasks  with `container` and `secondaryPlacements.container` loaded
     */
    private function sharedContainer(User $viewer, Collection $tasks): ?Container
    {
        $containersOf = fn (Task $task): array => collect([$task->container])
            ->merge($task->secondaryPlacements->map(fn (TaskContainerPlacement $placement): ?Container => $placement->container))
            ->filter()
            ->keyBy('id')
            ->all();

        $shared = $containersOf($tasks->first());

        foreach ($tasks as $task) {
            $shared = array_intersect_key($shared, $containersOf($task));
        }

        $visibleIds = $shared === [] ? [] : $this->visibleContainers($viewer)->whereKey(array_keys($shared))->pluck('id')->all();
        $shared = array_intersect_key($shared, array_flip(array_map('intval', $visibleIds)));
        $first = $tasks->first()->container;

        return collect($shared)->first(fn (Container $container): bool => $container->type === ContainerType::Project)
            ?? ($first !== null && isset($shared[$first->id]) ? $first : null);
    }

    private function title(int $count, ?Container $shared): string
    {
        $tasks = $count.' '.Str::plural('task', $count);

        return Str::limit($shared === null ? $tasks : "{$tasks} in {$shared->name}", RenameChatData::MAX_TITLE_LENGTH, '');
    }
}
