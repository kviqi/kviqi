<?php

namespace App\Actions\TaskComment;

use App\Actions\AgentQuestion\Helpers\ClearTaskAgentStates;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\TaskComment;

class DeleteTaskComment
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly ClearTaskAgentStates $clearTaskAgentStates,
    ) {}

    /**
     * Soft-delete a task comment. Soft-deleted roots are omitted from lists with their replies.
     * An agent's question it was is forgotten.
     */
    public function handle(TaskComment $comment): void
    {
        $comment->loadMissing('task.container');
        $stackId = (int) $comment->task->container->stack_id;
        $publicId = $comment->public_id;
        $taskPublicId = $comment->task->public_id;

        $comment->delete();
        $this->clearTaskAgentStates->forComment((int) $comment->id);

        $this->broadcastStackChange->forStackId($stackId, 'comment', $publicId, ['task_public_id' => $taskPublicId]);
    }
}
