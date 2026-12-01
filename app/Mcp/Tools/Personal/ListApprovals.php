<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentApproval\Helpers\BuildAgentApprovalData;
use App\Models\AiApproval;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_approvals')]
#[Description('What your agents are waiting for you to approve, such as new subtasks or a status change. Nothing changes until you decide with decide_approval. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListApprovals extends PersonalTool
{
    public function handle(BuildAgentApprovalData $buildAgentApprovalData): ResponseFactory
    {
        $person = $this->person();
        $approvals = AiApproval::query()->awaitingDecisionBy($person)->with('requester')->latest('id')->limit(50)->get();
        $links = $buildAgentApprovalData->visibleLinks($approvals, $person);
        $visibleTasks = $this->access->reachableTasks()
            ->whereKey($approvals->map(fn (AiApproval $approval): ?int => $approval->taskId())->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        return Response::structured([
            'approvals' => $approvals->map(fn (AiApproval $approval): array => $buildAgentApprovalData->build(
                $approval,
                $person,
                $visibleTasks->get($approval->taskId() ?? 0),
                $links,
            )->toArray())->all(),
        ]);
    }
}
