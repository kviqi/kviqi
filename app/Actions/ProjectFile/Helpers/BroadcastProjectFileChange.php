<?php

namespace App\Actions\ProjectFile\Helpers;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Container;
use App\Models\ProjectFile;
use App\Models\Task;

class BroadcastProjectFileChange
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Tell everyone on the stack a file changed, so open file lists and task sheets reload it.
     * Every change says the file's project and task, from what the caller has, or looked up.
     */
    public function handle(ProjectFile $file, ?Container $container = null, ?Task $task = null): void
    {
        $this->broadcastStackChange->forStackId($file->stack_id, 'project_file', $file->public_id, [
            'container_public_id' => $container->public_id ?? Container::query()->withoutGlobalScope('stack')->whereKey($file->container_id)->value('public_id'),
            'task_public_id' => $file->task_id === null ? null : ($task?->id === $file->task_id ? $task->public_id : Task::query()->withoutGlobalScopes()->whereKey($file->task_id)->value('public_id')),
        ]);
    }
}
