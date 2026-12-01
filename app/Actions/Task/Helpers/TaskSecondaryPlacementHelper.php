<?php

namespace App\Actions\Task\Helpers;

use App\Actions\Container\Helpers\VisibleContainerIds;
use App\Actions\Task\Data\TaskData;
use App\Enums\StatusType;
use App\Enums\TaskActivityEvent;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use BackedEnum;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

class TaskSecondaryPlacementHelper
{
    public function __construct(
        private readonly VisibleContainerIds $visibleContainerIds,
        private readonly TaskSourceMessageForViewer $taskSourceMessageForViewer,
    ) {}

    /**
     * @return array<int, string>
     */
    public static function taskPayloadRelations(): array
    {
        return [
            'container',
            'status',
            'team',
            'assignees',
            'activeAgentRuns:id,task_id',
            'stakeholders',
            'tags.container',
            'tags.stack',
            'secondaryPlacements.container',
            'secondaryPlacements.status',
            'parent.status',
        ];
    }

    /**
     * @throws ValidationException
     */
    public function ensureContainerIsSecondary(Task $task, Container $container): void
    {
        if ((int) $task->container_id === (int) $container->id) {
            throw ValidationException::withMessages([
                'container_public_id' => ['A task cannot be attached to its main container as a secondary placement.'],
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function ensureNoActivePlacement(Task $task, Container $container): void
    {
        $hasActivePlacement = TaskContainerPlacement::where('task_id', $task->id)
            ->where('container_id', $container->id)
            ->exists();

        if ($hasActivePlacement) {
            throw ValidationException::withMessages([
                'container_public_id' => ['The task is already attached to this secondary container.'],
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function requireActivePlacement(Task $task, Container $container): TaskContainerPlacement
    {
        /** @var TaskContainerPlacement|null $placement */
        $placement = TaskContainerPlacement::where('task_id', $task->id)
            ->where('container_id', $container->id)
            ->first();

        if ($placement === null) {
            throw ValidationException::withMessages([
                'container_public_id' => ['The task is not attached to this secondary container.'],
            ]);
        }

        return $placement;
    }

    /**
     * @throws ValidationException
     */
    public function resolveStatus(Container $container, ?string $statusKey): Status
    {
        $container->loadMissing('statusSet.statuses');

        if ($statusKey === null) {
            return $this->firstOpenStatus($container);
        }

        return $this->requireStatusInContainer($container, $statusKey);
    }

    /**
     * @throws ValidationException
     */
    public function requireStatusInContainer(Container $container, string $statusKey): Status
    {
        $container->loadMissing('statusSet.statuses');

        $status = $container->statusSet
            ->statuses
            ->firstWhere('key', $statusKey);

        if ($status === null) {
            throw ValidationException::withMessages([
                'status_key' => ['The provided status does not belong to this container\'s status set.'],
            ]);
        }

        return $status;
    }

    /**
     * @throws ValidationException
     */
    public function remapStatusOnContainerMove(Task $task, Container $targetContainer): Status
    {
        $targetContainer->loadMissing('statusSet.statuses');
        $currentType = $task->status->type;

        $sameTypeStatus = $targetContainer->statusSet
            ->statuses
            ->where('type', $currentType)
            ->sortBy('sort_order')
            ->first();

        if ($sameTypeStatus === null && $currentType === StatusType::Active) {
            $sameTypeStatus = $targetContainer->statusSet
                ->statuses
                ->where('type', StatusType::Open)
                ->sortBy('sort_order')
                ->first();
        }

        if ($sameTypeStatus === null) {
            throw ValidationException::withMessages([
                'container_public_id' => ['Cannot remap task status: target container\'s status set has no compatible status.'],
            ]);
        }

        return $sameTypeStatus;
    }

    public function nextPlacementSortOrder(int $containerId, int $statusId, ?int $excludePlacementId = null): int
    {
        $max = TaskContainerPlacement::where('container_id', $containerId)
            ->where('status_id', $statusId)
            ->when(
                $excludePlacementId !== null,
                fn ($query) => $query->where('id', '!=', $excludePlacementId),
            )
            ->max('sort_order');

        return $max === null ? 0 : (int) $max + 1;
    }

    /**
     * The sort order a task gets when it lands in a board column: the end of the
     * column for a root task. A subtask keeps its order within its parent.
     */
    public function sortOrderInColumn(Task $task, int $containerId, int $statusId): int
    {
        return $task->isSubtask()
            ? $task->sort_order
            : $this->nextMainTaskSortOrder($containerId, $statusId, $task->id);
    }

    public function nextMainTaskSortOrder(int $containerId, int $statusId, ?int $excludeTaskId = null): int
    {
        $max = Task::where('container_id', $containerId)
            ->where('status_id', $statusId)
            ->whereNull('parent_task_id')
            ->when(
                $excludeTaskId !== null,
                fn ($query) => $query->where('id', '!=', $excludeTaskId),
            )
            ->max('sort_order');

        return $max === null ? 0 : (int) $max + 1;
    }

    /**
     * @param  array<int, int>  $siblingIds
     * @return list<int>
     */
    public function orderedSiblingIdsWithMovedItem(array $siblingIds, int $movedId, int $position): array
    {
        $targetPosition = min($position, count($siblingIds));
        array_splice($siblingIds, $targetPosition, 0, [$movedId]);

        return $siblingIds;
    }

    /**
     * Put a dragged row into a board column (one container and status) and renumber the
     * column, the moved row included. The board shows main tasks and secondary placements
     * merged by sort order, main tasks first on a tie, so both kinds are renumbered as one
     * sequence.
     *
     * With `$afterPublicId` the row lands just below that row: null is the top, a subtask
     * that is not on the board stands for its parent, and an unknown row means the end.
     * Without it, `$position` is the index among rows of the moved row's own kind, which is
     * how the API has always used it.
     *
     * Only sort_order is written, without touching timestamps, and only where it changed
     * (the moved row is always written). Must run inside a transaction: the column is locked.
     *
     * @param  'task'|'placement'  $movedKind
     * @return int the moved row's new sort order
     */
    public function reorderBoardColumn(
        int $containerId,
        int $statusId,
        string $movedKind,
        int $movedId,
        ?int $position,
        string|Optional|null $afterPublicId,
    ): int {
        $rows = $this->boardColumnRows($containerId, $statusId, $movedKind, $movedId);

        $movedIndex = $afterPublicId instanceof Optional
            ? $this->indexForKindPosition($rows, $movedKind, $position)
            : $this->boardIndexAfter($rows, $afterPublicId);

        array_splice($rows, $movedIndex, 0, [['kind' => $movedKind, 'id' => $movedId, 'public_id' => '', 'sort_order' => null]]);

        foreach ($rows as $sortOrder => $row) {
            if ($row['sort_order'] === $sortOrder) {
                continue;
            }

            $query = $row['kind'] === 'task' ? Task::query() : TaskContainerPlacement::query();
            $query->whereKey($row['id'])->toBase()->update(['sort_order' => $sortOrder]);
        }

        return $movedIndex;
    }

    /**
     * The index just after `$afterPublicId` in an ordered list of public ids: 0 for null,
     * or null when it is not in the list.
     *
     * @param  array<int, string>  $publicIds
     */
    public function indexAfter(array $publicIds, ?string $afterPublicId): ?int
    {
        if ($afterPublicId === null) {
            return 0;
        }

        $index = array_search($afterPublicId, $publicIds, true);

        return $index === false ? null : $index + 1;
    }

    /**
     * The column's rows in board order, without the moved row, locked for the reorder.
     *
     * @param  'task'|'placement'  $movedKind
     * @return list<array{kind: string, id: int, public_id: string, sort_order: int|null}>
     */
    private function boardColumnRows(int $containerId, int $statusId, string $movedKind, int $movedId): array
    {
        $tasks = Task::query()
            ->where('container_id', $containerId)
            ->where('status_id', $statusId)
            ->whereNull('parent_task_id')
            ->when($movedKind === 'task', fn ($query) => $query->where('id', '!=', $movedId))
            ->lockForUpdate()
            ->get(['id', 'public_id', 'sort_order'])
            ->map(fn (Task $task): array => [
                'kind' => 'task',
                'id' => (int) $task->id,
                'public_id' => $task->public_id,
                'sort_order' => $task->sort_order,
            ]);

        $placements = TaskContainerPlacement::query()
            ->join('tasks', 'tasks.id', '=', 'task_container_placements.task_id')
            ->where('task_container_placements.container_id', $containerId)
            ->where('task_container_placements.status_id', $statusId)
            ->when($movedKind === 'placement', fn ($query) => $query->where('task_container_placements.id', '!=', $movedId))
            ->lockForUpdate()
            ->get(['task_container_placements.id', 'task_container_placements.sort_order', 'tasks.public_id'])
            ->map(fn (TaskContainerPlacement $placement): array => [
                'kind' => 'placement',
                'id' => (int) $placement->id,
                'public_id' => (string) $placement->getAttribute('public_id'),
                'sort_order' => $placement->sort_order,
            ]);

        return array_values($tasks->concat($placements)->sortBy([
            ['sort_order', 'asc'],
            ['kind', 'desc'],
            ['id', 'asc'],
        ])->all());
    }

    /**
     * @param  list<array{kind: string, id: int, public_id: string, sort_order: int|null}>  $rows
     */
    private function boardIndexAfter(array $rows, ?string $afterPublicId): int
    {
        $publicIds = array_column($rows, 'public_id');
        $index = $this->indexAfter($publicIds, $afterPublicId);

        if ($index === null) {
            $parentPublicId = Task::query()
                ->whereIn('id', Task::query()->select('parent_task_id')->where('public_id', $afterPublicId))
                ->value('public_id');
            $index = is_string($parentPublicId) ? $this->indexAfter($publicIds, $parentPublicId) : null;
        }

        return $index ?? count($rows);
    }

    /**
     * @param  list<array{kind: string, id: int, public_id: string, sort_order: int|null}>  $rows
     * @param  'task'|'placement'  $movedKind
     */
    private function indexForKindPosition(array $rows, string $movedKind, ?int $position): int
    {
        $sameKindIndexes = array_keys(array_filter($rows, fn (array $row): bool => $row['kind'] === $movedKind));

        return $sameKindIndexes[$position ?? count($sameKindIndexes)] ?? count($rows);
    }

    public function loadTaskForPayload(Task $task): Task
    {
        return $task->load(self::taskPayloadRelations());
    }

    /**
     * @param  bool  $withSourceMessage  also look up the chat message the task was made from, which only
     *                                   the task page and creating a task from a message show
     */
    public function taskData(Task $task, ?User $viewer = null, bool $withSourceMessage = false): TaskData
    {
        return TaskData::fromModel(
            $this->loadTaskForPayload($task),
            $viewer === null ? null : $this->visibleContainerIds->handle($viewer),
            $viewer !== null && $withSourceMessage ? $this->taskSourceMessageForViewer->handle($task, $viewer) : null,
        );
    }

    public function logActivity(
        Task $task,
        ?User $actor,
        TaskActivityEvent $event,
        ?Container $fromContainer = null,
        ?Container $toContainer = null,
        ?Status $fromStatus = null,
        ?Status $toStatus = null,
    ): void {
        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $actor?->id,
            'event' => $event->value,
            'from_status_id' => $fromStatus?->id,
            'from_status_name' => $fromStatus?->name,
            'from_status_type' => $this->resolveStatusTypeValue($fromStatus?->type),
            'to_status_id' => $toStatus?->id,
            'to_status_name' => $toStatus?->name,
            'to_status_type' => $this->resolveStatusTypeValue($toStatus?->type),
            'from_container_id' => $fromContainer?->id,
            'to_container_id' => $toContainer?->id,
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function firstOpenStatus(Container $container): Status
    {
        $firstOpenStatus = $container->statusSet
            ->statuses
            ->where('type', StatusType::Open)
            ->sortBy('sort_order')
            ->first();

        if ($firstOpenStatus === null) {
            throw ValidationException::withMessages([
                'status_key' => ['The container\'s status set has no open status.'],
            ]);
        }

        return $firstOpenStatus;
    }

    private function resolveStatusTypeValue(mixed $type): ?string
    {
        if ($type === null) {
            return null;
        }

        if ($type instanceof BackedEnum) {
            return (string) $type->value;
        }

        return (string) $type;
    }
}
