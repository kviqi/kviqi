<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\ProposedSubtaskData;
use App\Actions\AgentApproval\Data\ProposedTaskChangeData;
use App\Actions\AgentApproval\Data\ProposeTaskChangesData;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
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
#[Description('Propose changing any field of one or more tasks at once — title, description, status, priority, ROI, due date, time estimate, sprint points, team, tags, assignees, stakeholders or type — on tasks in the project your chat belongs to, tasks your chat is about, your own task, their subtasks, or any visible task from a direct inbox chat. They become one approval card. Nothing changes until the person who started this run approves it: the tool returns "pending" with an approval id, and you carry on or end your run as normal. Use list_tags to see available tags in a project first. At most '.ProposeTaskChangesData::MAX_TASKS.' tasks per proposal, and '.ProposeAgentAction::MAX_PER_RUN.' proposals per run.')]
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
                    'title' => $schema->string()->max(ProposedSubtaskData::MAX_TITLE_LENGTH)->description('New title, at most '.ProposedSubtaskData::MAX_TITLE_LENGTH.' characters.'),
                    'description' => $schema->string()->max(ProposedTaskChangeData::MAX_DESCRIPTION_LENGTH)->description('New description in Markdown (replaces the whole description). Give "" or "none" to clear it.'),
                    'status' => $schema->string()->description('The name or key of a status in the task\'s status set, such as "Done". When it is not one, the error lists the statuses there are.'),
                    'priority' => $schema->string()->enum([...array_column(TaskPriority::cases(), 'value'), ProposedTaskChangeData::NONE])->description('"none" clears it.'),
                    'roi' => $schema->string()->enum([...array_column(TaskRoi::cases(), 'value'), ProposedTaskChangeData::NONE])->description('Return on investment ("low", "medium", "high"), or "none" to clear it.'),
                    'due_date' => $schema->string()->description('YYYY-MM-DD, or "none" to clear it.'),
                    'time_estimate_minutes' => $schema->integer()->min(0)->description('Estimated effort in minutes, or 0 to clear it.'),
                    'sprint_points' => $schema->integer()->min(-1)->description('Sprint points (0 or more), or -1 to clear it.'),
                    'team' => $schema->string()->description('The name or key of a team in the workspace, or "none" to clear it.'),
                    'tags' => $schema->array()->items($schema->string()->max(100))->description('Full list of tag names or ids for this task in its container (use list_tags to see available tags). Give [] to clear all tags.'),
                    'assignee' => $schema->string()->description('The name or email of the person or agent who should be the task\'s only assignee, or "none" to unassign everyone. A person must be a member of the task\'s project.'),
                    'assignees' => $schema->array()->items($schema->string()->max(255))->description('Full list of names or emails to assign to this task (use instead of assignee when assigning multiple people/agents). Give [] to unassign everyone.'),
                    'stakeholders' => $schema->array()->items($schema->string()->max(255))->description('Full list of names or emails of stakeholders for this task. Give [] to clear stakeholders.'),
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
