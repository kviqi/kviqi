<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\ProposedTaskChangeData;
use App\Actions\AgentApproval\Data\ProposeTaskChangesData;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\Task;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ProposeTaskChanges->value)]
#[Description('Propose changing the status, priority, due date, assignee or type of several tasks at once: the tasks your chat is about, your own task, or their subtasks. They become one approval card. Nothing changes until the person who started this run approves it in their kviqi inbox: the tool returns "pending" with an approval id, and you carry on or end your run as normal. You hear how they decided the next time you work in your conversation with them. At most '.ProposeTaskChangesData::MAX_TASKS.' tasks per proposal, and '.ProposeAgentAction::MAX_PER_RUN.' proposals per run.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class ProposeTaskChanges extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'changes' => $schema->array()
                ->items($schema->object([
                    'task' => $schema->string()->description('The task id.')->required(),
                    'status' => $schema->string()->description('The name or key of a status in the task\'s status set, such as "Done". When it is not one, the error lists the statuses there are.'),
                    'priority' => $schema->string()->enum([...array_column(TaskPriority::cases(), 'value'), ProposedTaskChangeData::NONE])->description('"none" clears it.'),
                    'due_date' => $schema->string()->description('YYYY-MM-DD, or "none" to clear it.'),
                    'assignee' => $schema->string()->description('The name or email of the person or agent who should be the task\'s only assignee, or "none" to unassign everyone. A person must be a member of the task\'s project.'),
                    'type' => $schema->string()->enum(array_column(TaskType::cases(), 'value')),
                ]))
                ->min(1)
                ->max(ProposeTaskChangesData::MAX_TASKS)
                ->description('One entry per task, with only the fields to change.')
                ->required(),
        ];
    }

    /**
     * @throws AuthorizationException when this run may not write on one of the tasks
     */
    public function handle(Request $request, ProposeAgentAction $proposeAgentAction): ResponseFactory
    {
        $data = ProposeTaskChangesData::validateAndCreate(['changes' => $request->get('changes')]);
        $tasks = $this->gateway->writableTasks(array_values(array_unique(array_map(fn (ProposedTaskChangeData $change): string => $change->task, $data->changes))));

        return $this->respond($proposeAgentAction->taskChanges($this->gateway->run(), $this->gateway->viewer(), $this->gateway->author(), $tasks, $data, $this->modeOnAll($tasks)));
    }

    /**
     * The run's mode for the tool on every one of the tasks (`modeOn()`): it asks first, or is
     * off, when it would on any of them.
     *
     * @param  Collection<string, Task>  $tasks
     */
    private function modeOnAll(Collection $tasks): RoutinePermission
    {
        return $tasks
            ->map(fn (Task $task): RoutinePermission => $this->modeOn($task))
            ->first(fn (RoutinePermission $mode): bool => $mode !== RoutinePermission::DoIt)
            ?? $this->mode();
    }
}
