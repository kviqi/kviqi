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

class SyncSubtasksToParentStatus
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    public function handle(Task $parent, User $user): TaskData
    {
        $parent->loadMissing(['status', 'container.statusSet.statuses']);
        $this->subtasks->ensureRootTask($parent);

        DB::transaction(function () use ($parent): void {
            $this->subtasks->syncSubtasksToStatus($parent, $parent->status_id);
        });

        $this->placements->logActivity(
            task: $parent,
            actor: $user,
            event: TaskActivityEvent::SubtasksStatusSynced,
            toStatus: $parent->status,
        );

        $this->broadcastStackChange->forUser($user, 'task', $parent->public_id);

        return $this->placements->taskData($parent->fresh(), $user);
    }
}
