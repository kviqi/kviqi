<?php

namespace App\Actions\Task;

use App\Actions\Tag\Data\SyncTaskTagsData;
use App\Actions\Tag\SyncTaskTags;
use App\Actions\Task\Data\AttachTaskToContainerData;
use App\Actions\Task\Data\BulkTasksResultData;
use App\Actions\Task\Data\BulkUpdateTasksData;
use App\Actions\Task\Data\ChangeTaskSecondaryStatusData;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\ChangeTaskTypeData;
use App\Actions\Task\Data\MoveTaskToContainerData;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\Data\UpdateTaskData;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\ResolveBulkTasks;
use App\Enums\BulkTaskChange;
use App\Models\Container;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

class BulkUpdateTasks
{
    public function __construct(
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly ResolveBulkTasks $resolveBulkTasks,
        private readonly ChangeTaskStatus $changeTaskStatus,
        private readonly ChangeTaskSecondaryStatus $changeTaskSecondaryStatus,
        private readonly ChangeTaskType $changeTaskType,
        private readonly SyncTaskAssignees $syncTaskAssignees,
        private readonly UpdateTask $updateTask,
        private readonly SyncTaskTags $syncTaskTags,
        private readonly MoveTaskToContainer $moveTaskToContainer,
        private readonly AttachTaskToContainer $attachTaskToContainer,
        private readonly DetachTaskFromContainer $detachTaskFromContainer,
    ) {}

    /**
     * Make one change to the selected tasks of the container the person is looking at, all or
     * none: every task is checked first, then each is changed through the same action a single
     * change uses, inside one transaction. A task placed here secondarily has its placement's
     * status changed, and moving it moves that placement.
     *
     * @throws ValidationException when a task, status, tag, person or container is not allowed
     */
    public function handle(BulkUpdateTasksData $data, User $actor): BulkTasksResultData
    {
        $container = $this->resolveAccessibleContainer->handle($actor, $data->container_public_id);
        $ability = $data->change === BulkTaskChange::Status ? 'changeStatus' : 'update';
        $tasks = $this->resolveBulkTasks->handle($actor, $container, $data->task_public_ids, $ability);
        $change = $this->changeOf($data, $container, $tasks, $actor);

        $changed = DB::transaction(fn (): int => $tasks->filter(fn (Task $task): bool => $change($task))->count());

        return new BulkTasksResultData(changed: $changed);
    }

    /**
     * The change to make to each task, which returns false when the task already was as asked,
     * so it was left alone. The Data class requires the field each change reads (`required_if`),
     * and the container to move or add the tasks to is checked once, before any task changes.
     *
     * @param  Collection<int, Task>  $selected
     * @return Closure(Task): bool
     *
     * @throws ValidationException when the person can't see the target container
     */
    private function changeOf(BulkUpdateTasksData $data, Container $container, Collection $selected, User $actor): Closure
    {
        return match ($data->change) {
            BulkTaskChange::Status => fn (Task $task): bool => $this->changeStatus($task, $container, $data, $actor),
            BulkTaskChange::Type => fn (Task $task): bool => $this->changeType($task, $data, $actor),
            BulkTaskChange::Assignees => fn (Task $task): bool => $this->changeAssignees($task, $container, $data, $actor),
            BulkTaskChange::DueDate => fn (Task $task): bool => $this->update($task, new UpdateTaskData(due_date: $data->due_date), $actor),
            BulkTaskChange::Priority => fn (Task $task): bool => $this->update($task, new UpdateTaskData(priority: $data->priority), $actor),
            BulkTaskChange::Points => fn (Task $task): bool => $this->update($task, new UpdateTaskData(sprint_points: $data->points), $actor),
            BulkTaskChange::Tags => fn (Task $task): bool => $this->changeTags($task, $container, $data, $actor),
            BulkTaskChange::Move, BulkTaskChange::AddToContainer => $this->placementChange($data->change, $container, $this->targetContainer($data, $actor), $selected, $actor),
        };
    }

    /**
     * Moving each task to the target container, or adding it there as well.
     *
     * @param  Collection<int, Task>  $selected
     * @return Closure(Task): bool
     */
    private function placementChange(BulkTaskChange $change, Container $container, Container $targetContainer, Collection $selected, User $actor): Closure
    {
        return $change === BulkTaskChange::Move
            ? fn (Task $task): bool => $this->move($task, $container, $targetContainer, $selected, $actor)
            : fn (Task $task): bool => $this->addToContainer($task, $targetContainer, $actor);
    }

    /**
     * The container to move the tasks to or add them to.
     *
     * @throws ValidationException when the person can't see it
     */
    private function targetContainer(BulkUpdateTasksData $data, User $actor): Container
    {
        $publicId = $data->target_container_public_id instanceof Optional ? '' : $data->target_container_public_id;

        try {
            return $this->resolveAccessibleContainer->handle($actor, $publicId);
        } catch (ValidationException) {
            throw ValidationException::withMessages(['target_container_public_id' => ['The selected container is invalid.']]);
        }
    }

    private function changeStatus(Task $task, Container $container, BulkUpdateTasksData $data, User $actor): bool
    {
        if ((int) $task->container_id === (int) $container->id) {
            $this->changeTaskStatus->handle($task, ChangeTaskStatusData::from(['status_key' => $data->status_key]), $actor);
        } else {
            $this->changeTaskSecondaryStatus->handle($task, $container, ChangeTaskSecondaryStatusData::from(['status_key' => $data->status_key]), $actor);
        }

        return true;
    }

    private function changeType(Task $task, BulkUpdateTasksData $data, User $actor): bool
    {
        $this->changeTaskType->handle($task, ChangeTaskTypeData::from(['type' => $data->type]), $actor);

        return true;
    }

    private function update(Task $task, UpdateTaskData $change, User $actor): bool
    {
        $this->updateTask->handle($task, $change, $actor);

        return true;
    }

    /**
     * Add and remove assignees, keeping everyone else on the task.
     */
    private function changeAssignees(Task $task, Container $container, BulkUpdateTasksData $data, User $actor): bool
    {
        $current = $task->assignees->map(fn (User $assignee): string => $assignee->email)->all();
        $next = $this->addAndRemove($current, $this->list($data->add_assignee_emails), $this->list($data->remove_assignee_emails));

        if ($this->sameSet($current, $next)) {
            return false;
        }

        $this->syncTaskAssignees->handle($task, new SyncTaskAssigneesData(
            container_public_id: $container->public_id,
            assignee_emails: $next,
        ), $actor);

        return true;
    }

    /**
     * Add and remove tags of this container, keeping the task's other tags here. Tags of
     * other containers are not touched, as in `SyncTaskTags`.
     */
    private function changeTags(Task $task, Container $container, BulkUpdateTasksData $data, User $actor): bool
    {
        $current = $task->tags
            ->filter(fn (Tag $tag): bool => $tag->container_id === null || (int) $tag->container_id === (int) $container->id)
            ->map(fn (Tag $tag): string => $tag->public_id)
            ->values()
            ->all();
        $next = $this->addAndRemove($current, $this->list($data->add_tag_public_ids), $this->list($data->remove_tag_public_ids));

        if ($this->sameSet($current, $next)) {
            return false;
        }

        $this->syncTaskTags->handle($task, new SyncTaskTagsData(
            container_public_id: $container->public_id,
            tag_public_ids: $next,
        ), $actor);

        return true;
    }

    /**
     * Move a task out of this container into the target. A task whose main container is this
     * one moves there as `MoveTaskToContainer` does, and its subtasks go with it, so a selected
     * subtask whose parent is selected too is left to its parent. A task only placed here
     * moves its placement: it leaves this container and is added to the target, unless it is
     * there already.
     *
     * @param  Collection<int, Task>  $selected
     */
    private function move(Task $task, Container $container, Container $targetContainer, Collection $selected, User $actor): bool
    {
        if ((int) $targetContainer->id === (int) $container->id) {
            return false;
        }

        if ((int) $task->container_id === (int) $container->id) {
            if (! $this->resolveBulkTasks->isUnderSelectedParent($task, $selected)) {
                $this->moveTaskToContainer->handle($task, new MoveTaskToContainerData(container_public_id: $targetContainer->public_id), $actor);
            }

            return true;
        }

        $this->detachTaskFromContainer->handle($task, $container, $actor);
        $this->addToContainer($task, $targetContainer, $actor);

        return true;
    }

    /**
     * Also place a task in the target container, at its first open status. A task already
     * there is left alone.
     */
    private function addToContainer(Task $task, Container $targetContainer, User $actor): bool
    {
        if ($this->isPlacedIn($task, $targetContainer)) {
            return false;
        }

        $this->attachTaskToContainer->handle($task, new AttachTaskToContainerData(
            container_public_id: $targetContainer->public_id,
            status_key: null,
        ), $actor);

        return true;
    }

    /**
     * `Task::isPlacedIn()`, from the placements `ResolveBulkTasks` loaded. A move detaches only the
     * container being looked at, never the target, so they still answer for the target.
     */
    private function isPlacedIn(Task $task, Container $container): bool
    {
        return (int) $task->container_id === (int) $container->id
            || $task->secondaryPlacements->contains(fn (TaskContainerPlacement $placement): bool => (int) $placement->container_id === (int) $container->id);
    }

    /**
     * The current values with some added and some removed, compared without case, as emails are.
     *
     * @param  array<int, string>  $current
     * @param  array<int, string>  $add
     * @param  array<int, string>  $remove
     * @return list<string>
     */
    private function addAndRemove(array $current, array $add, array $remove): array
    {
        $removed = array_map(mb_strtolower(...), $remove);

        return array_values(collect([...$current, ...$add])
            ->unique(fn (string $value): string => mb_strtolower($value))
            ->reject(fn (string $value): bool => in_array(mb_strtolower($value), $removed, true))
            ->all());
    }

    /**
     * @param  array<int, string>  $current
     * @param  array<int, string>  $next
     */
    private function sameSet(array $current, array $next): bool
    {
        $normalize = fn (array $values): array => collect($values)->map(fn (string $value): string => mb_strtolower($value))->unique()->sort()->values()->all();

        return $normalize($current) === $normalize($next);
    }

    /**
     * @param  list<string>|Optional  $values
     * @return list<string>
     */
    private function list(array|Optional $values): array
    {
        return $values instanceof Optional ? [] : $values;
    }
}
