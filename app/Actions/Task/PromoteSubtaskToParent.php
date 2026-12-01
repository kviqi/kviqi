<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Enums\TaskActivityEvent;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PromoteSubtaskToParent
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    public function handle(Task $subtask, User $user): TaskData
    {
        $this->subtasks->ensureIsSubtask($subtask);

        DB::transaction(function () use ($subtask): void {
            $subtask->update(['parent_task_id' => null]);
        });

        $subtask->refresh();
        $this->subtasks->logSubtaskEvent($subtask, $user, TaskActivityEvent::SubtaskPromoted);

        $this->broadcastStackChange->forUser($user, 'task', $subtask->public_id);

        return $this->placements->taskData($subtask, $user);
    }
}
