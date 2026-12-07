<?php

namespace App\Http\Controllers\Api;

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
use App\Actions\Task\Data\BulkTasksResultData;
use App\Actions\Task\Data\BulkUpdateTasksData;
use App\Actions\Task\Data\ChangeTaskSecondaryStatusData;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\ChangeTaskTypeData;
use App\Actions\Task\Data\CreateSubtaskData;
use App\Actions\Task\Data\CreateTaskData;
use App\Actions\Task\Data\MoveSubtaskToParentData;
use App\Actions\Task\Data\MoveTaskToContainerData;
use App\Actions\Task\Data\PromoteBacklogTaskData;
use App\Actions\Task\Data\PromoteBacklogTaskResultData;
use App\Actions\Task\Data\ReorderSubtaskData;
use App\Actions\Task\Data\ReorderTaskData;
use App\Actions\Task\Data\ReorderTaskSecondaryPlacementData;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\Data\TaskActivityLogData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Data\UpdateTaskData;
use App\Actions\Task\DeleteTask;
use App\Actions\Task\DetachTaskFromContainer;
use App\Actions\Task\GetTask;
use App\Actions\Task\ListSubtasks;
use App\Actions\Task\ListTaskActivity;
use App\Actions\Task\ListTasks;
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
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function __construct(
        private readonly ListTasks $listTasks,
        private readonly GetTask $getTask,
        private readonly CreateTask $createTask,
        private readonly UpdateTask $updateTask,
        private readonly DeleteTask $deleteTask,
        private readonly ChangeTaskStatus $changeTaskStatus,
        private readonly ChangeTaskType $changeTaskType,
        private readonly ReorderTask $reorderTask,
        private readonly ListTaskActivity $listTaskActivity,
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

    /**
     * Return paginated tasks, optionally filtered by container.
     * Non-admins receive only tasks from containers they are members of.
     *
     * @return LengthAwarePaginator<int, TaskData>
     */
    public function index(Request $request): LengthAwarePaginator
    {
        Gate::authorize('viewAny', Task::class);

        $containerPublicId = $request->query('container_public_id')
            ? (string) $request->query('container_public_id')
            : null;

        return $this->listTasks->handle($request->user(), $containerPublicId);
    }

    /** Return a single task. */
    public function show(Task $task, Request $request): TaskData
    {
        Gate::authorize('view', $task);

        return $this->getTask->handle($task, $request->user());
    }

    /** Create a new task. */
    public function store(CreateTaskData $data, Request $request): TaskData
    {
        Gate::authorize('create', Task::class);

        return $this->createTask->handle($request->user(), $data);
    }

    /** Update a task. */
    public function update(UpdateTaskData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->updateTask->handle(
            $task,
            $data,
            $request->user(),
        );
    }

    /** Soft-delete a task. */
    public function destroy(Task $task): Response
    {
        Gate::authorize('delete', $task);

        $this->deleteTask->handle($task);

        return response()->noContent();
    }

    /**
     * Make one change to several tasks of a container, all or none. The action checks that the
     * person can see the container, that every task is in it, and that `TaskPolicy` allows the
     * change on each (`changeStatus` for a status, otherwise `update`), as a single change does.
     */
    public function bulkUpdate(BulkUpdateTasksData $data, Request $request): BulkTasksResultData
    {
        /** @var User $actor */
        $actor = $request->user();

        return $this->bulkUpdateTasks->handle($data, $actor);
    }

    /**
     * Delete several tasks of a container, all or none. The action checks that the person can
     * see the container, that every task is in it, and that `TaskPolicy` allows deleting each,
     * as a single delete does.
     */
    public function bulkDestroy(BulkDeleteTasksData $data, Request $request): BulkTasksResultData
    {
        /** @var User $actor */
        $actor = $request->user();

        return $this->bulkDeleteTasks->handle($data, $actor);
    }

    /** Change a task's status. */
    public function changeStatus(ChangeTaskStatusData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('changeStatus', $task);

        return $this->changeTaskStatus->handle($task, $data, $request->user());
    }

    /** Change a task's type. */
    public function changeType(ChangeTaskTypeData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->changeTaskType->handle($task, $data, $request->user());
    }

    /** Sync a task's assignees. */
    public function syncAssignees(SyncTaskAssigneesData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->syncTaskAssignees->handle($task, $data, $request->user());
    }

    /** Reorder a task within or across status groups. */
    public function reorder(ReorderTaskData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('reorder', $task);

        return $this->reorderTask->handle($task, $data, $request->user());
    }

    /** Attach a task to a secondary container. */
    public function attachContainer(AttachTaskToContainerData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        /** @var User $actor */
        $actor = $request->user();

        return $this->attachTaskToContainer->handle($task, $data, $actor);
    }

    /** Detach a task from a secondary container. */
    public function detachContainer(Task $task, Container $container, Request $request): Response
    {
        Gate::authorize('update', $task);

        /** @var User $actor */
        $actor = $request->user();

        $this->detachTaskFromContainer->handle($task, $container, $actor);

        return response()->noContent();
    }

    /** Change a task's status inside a secondary container. */
    public function changeSecondaryStatus(
        ChangeTaskSecondaryStatusData $data,
        Task $task,
        Container $container,
        Request $request,
    ): TaskData {
        Gate::authorize('changeStatus', $task);

        /** @var User $actor */
        $actor = $request->user();

        return $this->changeTaskSecondaryStatus->handle($task, $container, $data, $actor);
    }

    /** Reorder a task inside a secondary container. */
    public function reorderSecondaryPlacement(
        ReorderTaskSecondaryPlacementData $data,
        Task $task,
        Container $container,
        Request $request,
    ): TaskData {
        Gate::authorize('reorder', $task);

        /** @var User $actor */
        $actor = $request->user();

        return $this->reorderTaskSecondaryPlacement->handle($task, $container, $data, $actor);
    }

    /**
     * Return the activity log for a task.
     *
     * @return Collection<int, TaskActivityLogData>
     */
    public function activity(Task $task): Collection
    {
        Gate::authorize('viewActivity', $task);

        return $this->listTaskActivity->handle($task);
    }

    /**
     * Return subtasks for a task.
     *
     * @return Collection<int, TaskData>
     */
    public function indexSubtasks(Task $task, Request $request): Collection
    {
        Gate::authorize('view', $task);

        return $this->listSubtasks->handle($task, $request->user());
    }

    /** Create a subtask under a parent task. */
    public function storeSubtask(CreateSubtaskData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->createSubtask->handle($task, $request->user(), $data);
    }

    /** Reorder a subtask within its parent. */
    public function reorderSubtask(ReorderSubtaskData $data, Task $task, Task $subtask, Request $request): TaskData
    {
        Gate::authorize('update', $task);
        $this->ensureSubtaskOfParent($subtask, $task);

        return $this->reorderSubtask->handle($task, $subtask, $data, $request->user());
    }

    /** Sync all subtasks to the parent's status. */
    public function syncSubtasksStatus(Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->syncSubtasksToParentStatus->handle($task, $request->user());
    }

    /** Promote a subtask to a top-level task. */
    public function promote(Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->promoteSubtaskToParent->handle($task, $request->user());
    }

    /** Promote a backlog task to the current or upcoming sprint. */
    public function promoteFromBacklog(PromoteBacklogTaskData $data, Task $task, Request $request): PromoteBacklogTaskResultData
    {
        Gate::authorize('update', $task);

        return $this->promoteBacklogTaskToSprint->handle($task, $data, $request->user());
    }

    /** Move a task to a different container. */
    public function moveContainer(MoveTaskToContainerData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->moveTaskToContainer->handle($task, $data, $request->user());
    }

    /** Move a subtask to a different parent task. */
    public function moveParent(MoveSubtaskToParentData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->moveSubtaskToParent->handle($task, $data, $request->user());
    }

    private function ensureSubtaskOfParent(Task $subtask, Task $parent): void
    {
        if ((int) $subtask->parent_task_id !== (int) $parent->id) {
            abort(404);
        }
    }
}
