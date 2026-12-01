<?php

namespace App\Actions\Container\Helpers;

use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Validation\ValidationException;

class EnsureContainerNotDoneTaskLimit
{
    public const MAX_NOT_DONE_TASKS = 100;

    /**
     * @param  Task|null  $movingTask  a task moving its main container here; its own placement here is not counted, since the move removes it
     *
     * @throws ValidationException when the container already has the maximum number of not-done board tasks
     */
    public function handle(Container $container, Status $status, ?Task $movingTask = null): void
    {
        if (! $status->type->countsTowardWorkload()) {
            return;
        }

        if ($this->countNotDoneBoardTasks($container, $movingTask) >= self::MAX_NOT_DONE_TASKS) {
            throw ValidationException::withMessages([
                'container_public_id' => [
                    'This container already has the maximum of '.self::MAX_NOT_DONE_TASKS.' active tasks.',
                ],
            ]);
        }
    }

    public function countNotDoneBoardTasks(Container $container, ?Task $excludingPlacementOf = null): int
    {
        $mainCount = Task::query()
            ->where('container_id', $container->id)
            ->whereNull('parent_task_id')
            ->whereHas('status', fn ($query) => $query->whereNotIn('type', StatusType::excludedFromWorkload()))
            ->count();

        $secondaryCount = TaskContainerPlacement::query()
            ->where('container_id', $container->id)
            ->when($excludingPlacementOf !== null, fn ($query) => $query->where('task_id', '!=', $excludingPlacementOf->id))
            ->whereHas('status', fn ($query) => $query->whereNotIn('type', StatusType::excludedFromWorkload()))
            ->count();

        return $mainCount + $secondaryCount;
    }
}
