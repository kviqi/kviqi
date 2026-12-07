<?php

namespace App\Actions\Task;

use App\Actions\Task\Data\BulkDeleteTasksData;
use App\Actions\Task\Data\BulkTasksResultData;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\ResolveBulkTasks;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkDeleteTasks
{
    public function __construct(
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly ResolveBulkTasks $resolveBulkTasks,
        private readonly DeleteTask $deleteTask,
    ) {}

    /**
     * Delete the selected tasks of a container, all or none. Each goes through `DeleteTask`,
     * so its subtasks go with it and agents working on it stop. A selected subtask whose
     * parent is selected too goes with its parent.
     *
     * @throws ValidationException when the container is not visible, or a task is not in it or
     *                             may not be deleted
     */
    public function handle(BulkDeleteTasksData $data, User $actor): BulkTasksResultData
    {
        $container = $this->resolveAccessibleContainer->handle($actor, $data->container_public_id, []);
        $tasks = $this->resolveBulkTasks->handle($actor, $container, $data->task_public_ids, 'delete');

        DB::transaction(function () use ($tasks): void {
            $tasks
                ->reject(fn (Task $task): bool => $this->resolveBulkTasks->isUnderSelectedParent($task, $tasks))
                ->each(fn (Task $task) => $this->deleteTask->handle($task));
        });

        return new BulkTasksResultData(changed: $tasks->count());
    }
}
