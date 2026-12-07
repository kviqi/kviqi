<?php

namespace App\Http\Controllers\Web;

use App\Actions\Container\GetContainer;
use App\Actions\Task\AttachTaskToContainer;
use App\Actions\Task\BulkDeleteTasks;
use App\Actions\Task\BulkUpdateTasks;
use App\Actions\Task\ChangeTaskSecondaryStatus;
use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\ChangeTaskType;
use App\Actions\Task\CreateSubtask;
use App\Actions\Task\CreateTask;
use App\Actions\Task\Data\AttachTaskToContainerData;
use App\Actions\Task\Data\BulkDeleteTasksData;
use App\Actions\Task\Data\BulkUpdateTasksData;
use App\Actions\Task\Data\ChangeTaskSecondaryStatusData;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\ChangeTaskTypeData;
use App\Actions\Task\Data\CreateSubtaskData;
use App\Actions\Task\Data\CreateTaskData;
use App\Actions\Task\Data\MoveSubtaskToParentData;
use App\Actions\Task\Data\MoveTaskToContainerData;
use App\Actions\Task\Data\PromoteBacklogTaskData;
use App\Actions\Task\Data\ReorderSubtaskData;
use App\Actions\Task\Data\ReorderTaskData;
use App\Actions\Task\Data\ReorderTaskSecondaryPlacementData;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\Data\UpdateTaskData;
use App\Actions\Task\DeleteTask;
use App\Actions\Task\DetachTaskFromContainer;
use App\Actions\Task\GetTask;
use App\Actions\Task\Helpers\ResolveTaskViewContainer;
use App\Actions\Task\ListSubtasks;
use App\Actions\Task\MoveSubtaskToParent;
use App\Actions\Task\MoveTaskToContainer;
use App\Actions\Task\PromoteBacklogTaskToSprint;
use App\Actions\Task\PromoteSubtaskToParent;
use App\Actions\Task\ReorderSubtask;
use App\Actions\Task\ReorderTask;
use App\Actions\Task\ReorderTaskSecondaryPlacement;
use App\Actions\Task\SyncSubtasksToParentStatus;
use App\Actions\Task\SyncTaskAssignees;
use App\Actions\Task\UpdateTask;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function __construct(
        private readonly GetTask $getTask,
        private readonly GetContainer $getContainer,
        private readonly ResolveTaskViewContainer $resolveTaskViewContainer,
        private readonly CreateTask $createTask,
        private readonly UpdateTask $updateTask,
        private readonly DeleteTask $deleteTask,
        private readonly ChangeTaskStatus $changeTaskStatus,
        private readonly ChangeTaskType $changeTaskType,
        private readonly ReorderTask $reorderTask,
        private readonly AttachTaskToContainer $attachTaskToContainer,
        private readonly DetachTaskFromContainer $detachTaskFromContainer,
        private readonly ChangeTaskSecondaryStatus $changeTaskSecondaryStatus,
        private readonly ReorderTaskSecondaryPlacement $reorderTaskSecondaryPlacement,
        private readonly CreateSubtask $createSubtask,
        private readonly ListSubtasks $listSubtasks,
        private readonly ReorderSubtask $reorderSubtask,
        private readonly SyncSubtasksToParentStatus $syncSubtasksToParentStatus,
        private readonly SyncTaskAssignees $syncTaskAssignees,
        private readonly PromoteSubtaskToParent $promoteSubtaskToParent,
        private readonly PromoteBacklogTaskToSprint $promoteBacklogTaskToSprint,
        private readonly MoveTaskToContainer $moveTaskToContainer,
        private readonly MoveSubtaskToParent $moveSubtaskToParent,
        private readonly BulkUpdateTasks $bulkUpdateTasks,
        private readonly BulkDeleteTasks $bulkDeleteTasks,
    ) {}

    /** Render a single task page. */
    public function show(Task $task, Request $request): Response
    {
        Gate::authorize('view', $task);

        return Inertia::render('tasks/show', [
            'task' => fn () => $this->getTask->handle($task, $request->user()),
            'container' => fn () => $this->getContainer->handle(
                $this->resolveTaskViewContainer->handle($task, $request->user()),
            ),
        ]);
    }

    /** Create a new task. */
    public function store(CreateTaskData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', Task::class);

        $this->createTask->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Update a task. */
    public function update(UpdateTaskData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $this->updateTask->handle(
            $task,
            $data,
            $request->user(),
        );

        return redirect()->back();
    }

    /**
     * Soft-delete a task, and go back. Going back to the deleted task's own page would 404, so a
     * delete from there goes to the container the person was viewing it in instead.
     */
    public function destroy(Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $cameFromTaskPage = $this->pathOf(url()->previous()) === $this->pathOf(route('tasks.show', $task));
        $container = $cameFromTaskPage
            ? $this->resolveTaskViewContainer->handle($task, $request->user())
            : null;

        $this->deleteTask->handle($task);

        return $container
            ? redirect()->route('containers.show', $container)
            : redirect()->back();
    }

    /**
     * Make one change to several tasks of a container, all or none. The action checks that the
     * person can see the container, that every task is in it, and that `TaskPolicy` allows the
     * change on each (`changeStatus` for a status, otherwise `update`), as a single change does.
     */
    public function bulkUpdate(BulkUpdateTasksData $data, Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->bulkUpdateTasks->handle($data, $actor);

        return redirect()->back();
    }

    /**
     * Delete several tasks of a container, all or none. The action checks that the person can
     * see the container, that every task is in it, and that `TaskPolicy` allows deleting each,
     * as a single delete does.
     */
    public function bulkDestroy(BulkDeleteTasksData $data, Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->bulkDeleteTasks->handle($data, $actor);

        return redirect()->back();
    }

    /** A URL's path without a trailing slash, to compare two URLs whatever their query. */
    private function pathOf(string $url): string
    {
        return rtrim((string) parse_url($url, PHP_URL_PATH), '/');
    }

    /** Change a task's status. */
    public function changeStatus(ChangeTaskStatusData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('changeStatus', $task);

        $this->changeTaskStatus->handle($task, $data, $request->user());

        return redirect()->back();
    }

    /** Change a task's type. */
    public function changeType(ChangeTaskTypeData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $this->changeTaskType->handle($task, $data, $request->user());

        return redirect()->back();
    }

    /** Reorder a task within or across status groups. */
    public function reorder(ReorderTaskData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('reorder', $task);

        $this->reorderTask->handle($task, $data, $request->user());

        return redirect()->back();
    }

    /** Attach a task to a secondary container. */
    public function attachContainer(AttachTaskToContainerData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        /** @var User $actor */
        $actor = $request->user();

        $this->attachTaskToContainer->handle($task, $data, $actor);

        return redirect()->back();
    }

    /** Detach a task from a secondary container. */
    public function detachContainer(Task $task, Container $container, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        /** @var User $actor */
        $actor = $request->user();

        $this->detachTaskFromContainer->handle($task, $container, $actor);

        return redirect()->back();
    }

    /** Change a task's status inside a secondary container. */
    public function changeSecondaryStatus(
        ChangeTaskSecondaryStatusData $data,
        Task $task,
        Container $container,
        Request $request,
    ): RedirectResponse {
        Gate::authorize('changeStatus', $task);

        /** @var User $actor */
        $actor = $request->user();

        $this->changeTaskSecondaryStatus->handle($task, $container, $data, $actor);

        return redirect()->back();
    }

    /** Reorder a task inside a secondary container. */
    public function reorderSecondaryPlacement(
        ReorderTaskSecondaryPlacementData $data,
        Task $task,
        Container $container,
        Request $request,
    ): RedirectResponse {
        Gate::authorize('reorder', $task);

        /** @var User $actor */
        $actor = $request->user();

        $this->reorderTaskSecondaryPlacement->handle($task, $container, $data, $actor);

        return redirect()->back();
    }

    /** Sync a task's assignees. */
    public function syncAssignees(SyncTaskAssigneesData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $this->syncTaskAssignees->handle($task, $data, $request->user());

        return redirect()->back();
    }

    public function indexSubtasks(Task $task, Request $request): Collection
    {
        Gate::authorize('view', $task);

        return $this->listSubtasks->handle($task, $request->user());
    }

    public function storeSubtask(CreateSubtaskData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $this->createSubtask->handle($task, $request->user(), $data);

        return redirect()->back();
    }

    public function reorderSubtask(ReorderSubtaskData $data, Task $task, Task $subtask, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);
        $this->ensureSubtaskOfParent($subtask, $task);

        $this->reorderSubtask->handle($task, $subtask, $data, $request->user());

        return redirect()->back();
    }

    public function syncSubtasksStatus(Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $this->syncSubtasksToParentStatus->handle($task, $request->user());

        return redirect()->back();
    }

    public function promote(Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $this->promoteSubtaskToParent->handle($task, $request->user());

        return redirect()->back();
    }

    public function promoteFromBacklog(PromoteBacklogTaskData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $result = $this->promoteBacklogTaskToSprint->handle($task, $data, $request->user());

        if ($result->should_prompt_create_upcoming_sprint) {
            return redirect()->back()->withErrors([
                'target' => $result->prompt_message ?? 'No upcoming sprint exists yet. Create one and retry promotion.',
            ]);
        }

        return redirect()->back();
    }

    public function moveContainer(MoveTaskToContainerData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $this->moveTaskToContainer->handle($task, $data, $request->user());

        return redirect()->back();
    }

    public function moveParent(MoveSubtaskToParentData $data, Task $task, Request $request): RedirectResponse
    {
        Gate::authorize('update', $task);

        $this->moveSubtaskToParent->handle($task, $data, $request->user());

        return redirect()->back();
    }

    private function ensureSubtaskOfParent(Task $subtask, Task $parent): void
    {
        if ((int) $subtask->parent_task_id !== (int) $parent->id) {
            abort(404);
        }
    }
}
