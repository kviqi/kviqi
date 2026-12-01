<?php

namespace App\Actions\Task;

use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Models\AiRun;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

class DeleteTask
{
    public function __construct(
        private readonly TaskSubtaskHelper $subtasks,
        private readonly CancelAgentRun $cancelAgentRun,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Soft-delete a task and stop any agents working on it, or on its subtasks.
     * The activity log row is written by the LogsTaskActivity trait.
     */
    public function handle(Task $task): void
    {
        $task->loadMissing('container');
        $stackId = (int) $task->container->stack_id;
        $publicId = $task->public_id;

        AiRun::query()
            ->active()
            ->whereIn('task_id', [$task->id, ...$task->subtasks()->pluck('id')])
            ->get()
            ->each(fn (AiRun $run) => $this->cancelAgentRun->handle($run));

        $this->deleteTaskAtomically($task);

        $this->broadcastStackChange->forStackId($stackId, 'task', $publicId);
    }

    private function deleteTaskAtomically(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            if ($task->isRoot()) {
                $this->subtasks->cascadeSoftDeleteSubtasks($task);
            }

            $task->secondaryPlacements()->delete();
            $task->delete();
        });
    }
}
