<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\ProposeTaskStatusChangeData;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Enums\GatewayTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ChangeTaskStatus->value)]
#[Description('Propose moving a task you may change (your own task or its subtasks, a task in the project whose chat you answer in, a task in your routine\'s scope, or a visible task from a direct inbox chat) to another status in its status set. Nothing changes until the person who started this run approves it in their kviqi inbox: the tool returns "pending" with an approval id, and you carry on or end your run as normal. You hear how they decided the next time you work in your conversation with them. At most '.ProposeAgentAction::MAX_PER_RUN.' proposals per run.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class ChangeTaskStatus extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The id of the task to move.')->required(),
            'status' => $schema->string()->description('The name or key of a status in the task\'s status set, such as "Done". When it is not one, the error lists the statuses there are.')->required(),
        ];
    }

    public function handle(Request $request, ProposeAgentAction $proposeAgentAction): ResponseFactory
    {
        $task = $this->requestedWritableTask($request);
        $data = ProposeTaskStatusChangeData::validateAndCreate([
            'task' => $request->get('task'),
            'status' => $request->get('status'),
        ]);

        return $this->respond($proposeAgentAction->statusChange($this->gateway->run(), $this->gateway->viewer(), $this->gateway->author(), $task, $data, $this->modeOn($task)));
    }
}
