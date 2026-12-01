<?php

namespace App\Actions\PullRequest;

use App\Actions\PullRequest\Helpers\ResolveTaskStackId;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Task;
use App\Models\TaskPullRequest;

class DetachPullRequest
{
    public function __construct(
        private readonly ResolveTaskStackId $resolveTaskStackId,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Remove a pull request from its task. Nothing changes on GitHub.
     */
    public function handle(Task $task, TaskPullRequest $pullRequest): void
    {
        $pullRequest->delete();

        $this->broadcastStackChange->forStackId($this->resolveTaskStackId->handle($task), 'task_pull_requests', $task->public_id);
    }
}
