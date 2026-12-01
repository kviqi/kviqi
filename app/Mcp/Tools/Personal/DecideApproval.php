<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\DenyAgentAction;
use App\Models\AiApproval;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('decide_approval')]
#[Description('Approve or deny what an agent proposed, as proposed. Approving makes the change straight away, such as creating the subtasks. Check with the person before approving. For a file to save whose preview is truncated, read all of it with read_approval_file first.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DecideApproval extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'approval' => $schema->string()->description('The approval id.')->required(),
            'decision' => $schema->string()->enum(['approve', 'deny'])->required(),
        ];
    }

    public function handle(Request $request, ApproveAgentAction $approveAgentAction, DenyAgentAction $denyAgentAction): ResponseFactory
    {
        $arguments = $request->validate(['decision' => ['required', 'string', 'in:approve,deny']]);
        $approval = $this->requested($request, AiApproval::class, 'approval');
        $this->authorize('decide', $approval);

        $decided = $arguments['decision'] === 'approve'
            ? $approveAgentAction->handle($this->person(), $approval)
            : $denyAgentAction->handle($this->person(), $approval);

        return Response::structured($decided->toArray());
    }
}
