<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\ProposedSubtaskData;
use App\Actions\AgentApproval\Data\ProposeTasksData;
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

#[Name(GatewayTool::ProposeTasks->value)]
#[Description('Propose new tasks in a container (a project, list or sprint), for example when the person asks you to turn your chat into tasks. Nothing is created until the person who started this run approves it, and they may edit the tasks first: the tool returns "pending" with an approval id, and you carry on or end your run as normal. The proposal and how they decided show up in the conversation you answer in. Find a container id with search_workspace or get_container. At most '.ProposeTasksData::MAX_TASKS.' tasks per proposal, and '.ProposeAgentAction::MAX_PER_RUN.' proposals per run.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class ProposeTasks extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The id of the container to add the tasks to.')->required(),
            'tasks' => $schema->array()
                ->items($schema->object([
                    'title' => $schema->string()->max(ProposedSubtaskData::MAX_TITLE_LENGTH)->description('At most '.ProposedSubtaskData::MAX_TITLE_LENGTH.' characters.')->required(),
                    'description' => $schema->string()->max(ProposedSubtaskData::MAX_DESCRIPTION_LENGTH)->description('In Markdown. At most '.ProposedSubtaskData::MAX_DESCRIPTION_LENGTH.' characters.'),
                ]))
                ->min(1)
                ->max(ProposeTasksData::MAX_TASKS)
                ->description('The tasks to create, in order.')
                ->required(),
        ];
    }

    /**
     * @throws AuthorizationException when this run may not reach the container, or a run with
     *                                its own grant names one outside its scope
     */
    public function handle(Request $request, ProposeAgentAction $proposeAgentAction): ResponseFactory
    {
        $arguments = $request->validate(['container' => ['required', 'string', 'max:32']]);

        $run = $this->gateway->run();
        $container = $this->gateway->container($arguments['container']);

        if ($run->hasOwnGrant() && (int) $container->id !== (int) $run->scope_container_id) {
            throw new AuthorizationException('This run adds tasks only in its scope.');
        }

        $data = ProposeTasksData::validateAndCreate(['tasks' => $request->get('tasks')]);

        return $this->respond($proposeAgentAction->tasks($run, $this->gateway->viewer(), $this->gateway->author(), $container, $data, $this->mode()));
    }
}
