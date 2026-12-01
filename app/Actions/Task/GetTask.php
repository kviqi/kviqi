<?php

namespace App\Actions\Task;

use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Models\Task;
use App\Models\User;

class GetTask
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
    ) {}

    public function handle(Task $task, ?User $viewer = null): TaskData
    {
        $task->loadCount('subtasks');

        return $this->placements->taskData($task, $viewer, withSourceMessage: true);
    }
}
