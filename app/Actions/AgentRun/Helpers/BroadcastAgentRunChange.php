<?php

namespace App\Actions\AgentRun\Helpers;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;

/**
 * Tells the stack a run changed. The `agent_run` hint carries the run's `task_public_id` and
 * `agent_public_id`, so only the task and agent it is about refetch.
 */
class BroadcastAgentRunChange
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Pass `$startedOrEnded` when the run was queued, claimed, finished or cancelled, so the
     * agent's working state also refreshes through an `agent_working` hint carrying
     * `agent_public_id`. The run's `task` and `agent` are read when loaded, so a caller
     * broadcasting often can eager-load them (`id` and `public_id` are enough).
     */
    public function handle(AiRun $run, bool $startedOrEnded = false): void
    {
        $stackPublicId = $this->broadcastStackChange->stackPublicId($run->stack_id);

        if ($stackPublicId === null) {
            return;
        }

        $agentPublicId = $this->agentPublicId($run);

        $this->broadcastStackChange->handle($stackPublicId, 'agent_run', $run->public_id, [
            'task_public_id' => $this->taskPublicId($run),
            'agent_public_id' => $agentPublicId,
        ]);

        if ($startedOrEnded && $agentPublicId !== null) {
            $this->broadcastStackChange->handle($stackPublicId, 'agent_working', $agentPublicId, [
                'agent_public_id' => $agentPublicId,
            ]);
        }
    }

    private function taskPublicId(AiRun $run): ?string
    {
        if ($run->task_id === null) {
            return null;
        }

        $publicId = $run->relationLoaded('task')
            ? $run->task?->public_id
            : Task::query()->withoutGlobalScopes()->whereKey($run->task_id)->value('public_id');

        return is_string($publicId) ? $publicId : null;
    }

    private function agentPublicId(AiRun $run): ?string
    {
        $publicId = $run->relationLoaded('agent')
            ? $run->agent?->public_id
            : AiAgent::query()->withoutGlobalScopes()->whereKey($run->agent_id)->value('public_id');

        return is_string($publicId) ? $publicId : null;
    }
}
