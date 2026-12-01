<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\ChangeTaskTypeData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Models\Task;
use App\Models\User;

class ChangeTaskType
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    public function handle(Task $task, ChangeTaskTypeData $data, User $actor): TaskData
    {
        $task->update(['type' => $data->type->value]);

        $task->loadMissing('container');
        $this->broadcastStackChange->forStackId((int) $task->container->stack_id, 'task', $task->public_id);

        return $this->placements->taskData($task, $actor);
    }
}
