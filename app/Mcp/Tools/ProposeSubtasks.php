<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\ProposedSubtaskData;
use App\Actions\AgentApproval\Data\ProposeSubtasksData;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Enums\GatewayTool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ProposeSubtasks->value)]
#[Description('Propose subtasks under the task you were asked to work on, or another task you may change. Nothing is created until the person who started this run approves it in their kviqi inbox: the tool returns "pending" with an approval id, and you carry on or end your run as normal. You hear how they decided the next time you work in your conversation with them. At most '.ProposeSubtasksData::MAX_SUBTASKS.' subtasks per proposal, and '.ProposeAgentAction::MAX_PER_RUN.' proposals per run.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class ProposeSubtasks extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The id of the task to add the subtasks to. Defaults to the task you were asked to work on.'),
            'subtasks' => $schema->array()
                ->items($schema->object([
                    'title' => $schema->string()->max(ProposedSubtaskData::MAX_TITLE_LENGTH)->description('At most '.ProposedSubtaskData::MAX_TITLE_LENGTH.' characters.')->required(),
                    'description' => $schema->string()->max(ProposedSubtaskData::MAX_DESCRIPTION_LENGTH)->description('In Markdown. At most '.ProposedSubtaskData::MAX_DESCRIPTION_LENGTH.' characters.'),
                ]))
                ->min(1)
                ->max(ProposeSubtasksData::MAX_SUBTASKS)
                ->description('The subtasks to create, in order.')
                ->required(),
        ];
    }

    /**
     * @throws AuthorizationException when this run may not write on the task, or has no task and names none
     */
    public function handle(Request $request, ProposeAgentAction $proposeAgentAction): ResponseFactory
    {
        $run = $this->gateway->run();
        $task = $request->get('task') !== null ? $this->requestedWritableTask($request) : $this->gateway->runTask();
        $data = ProposeSubtasksData::validateAndCreate(['subtasks' => $request->get('subtasks')]);

        return $this->respond($proposeAgentAction->subtasks($run, $this->gateway->viewer(), $this->gateway->author(), $task, $data, $this->modeOn($task)));
    }
}
