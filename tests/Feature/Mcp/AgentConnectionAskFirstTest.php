<?php

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\RoutinePermission;
use App\Mcp\Servers\AgentGatewayServer;
use App\Models\AiApproval;
use App\Models\AiConnectionGrant;
use App\Models\AiRun;

/**
 * `connectionGatewayFixture()` with its connection granted to the agent and `cancel_order` set
 * to Ask first, acting for the run.
 *
 * @param  array<string, mixed>  $runAttributes
 * @return array<string, mixed>
 */
function askFirstFixture(RoutinePermission $mode = RoutinePermission::AskFirst): array
{
    $fixture = connectionGatewayFixture();
    $fixture['cancel']->update(['mode' => $mode]);
    grantAndIssue($fixture, ['agent_id' => $fixture['agent']->id]);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 */
function proposedCall(array $fixture): AiApproval
{
    return AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
}

describe('an outside tool set to Ask first', function (): void {
    it('proposes the call with exactly what it would send, and calls nothing', function (): void {
        $fixture = askFirstFixture();

        AgentGatewayServer::tool(connectionTool($fixture, 'cancel'), ['id' => 'A-1'])->assertOk()->assertSee('Asked for approval');

        $approval = proposedCall($fixture);
        expect($approval->kind)->toBe(AgentApprovalKind::OutsideTool)
            ->and($approval->status)->toBe(AgentApprovalStatus::Pending)
            ->and($approval->action['connection']['name'])->toBe('Shipping')
            ->and($approval->action['tool'])->toBe('cancel_order')
            ->and($approval->action['arguments'])->toBe(['id' => 'A-1'])
            ->and($fixture['server']->calls)->toBe([]);
    });

    it('makes the call once approved, and starts the agent again with the answer', function (): void {
        $fixture = askFirstFixture();
        AgentGatewayServer::tool(connectionTool($fixture, 'cancel'), ['id' => 'A-1']);

        app(ApproveAgentAction::class)->handle($fixture['requester'], proposedCall($fixture));

        $approval = proposedCall($fixture);
        $followUp = AiRun::query()->where('agent_id', $fixture['agent']->id)->whereKeyNot($fixture['run']->id)->sole();
        expect($approval->status)->toBe(AgentApprovalStatus::Approved)
            ->and($approval->result_message)->toBe('Called cancel_order on Shipping. It answered: Answer from cancel_order')
            ->and($followUp->task_id)->toBe($fixture['run']->task_id)
            ->and($followUp->prompt)->toContain('Answer from cancel_order')
            ->and($fixture['server']->calls)->toHaveCount(1)
            ->and($fixture['server']->calls[0]['arguments'])->toBe(['id' => 'A-1']);
    });

    it('doesn\'t make an approved call once the grant is gone', function (): void {
        $fixture = askFirstFixture();
        AgentGatewayServer::tool(connectionTool($fixture, 'cancel'), ['id' => 'A-1']);
        AiConnectionGrant::query()->where('connection_id', $fixture['connection']->id)->delete();

        app(ApproveAgentAction::class)->handle($fixture['requester'], proposedCall($fixture));

        expect(proposedCall($fixture)->status)->toBe(AgentApprovalStatus::Failed)
            ->and($fixture['server']->calls)->toBe([]);
    });

    it('also asks first in a routine\'s run before a tool that changes something, even one set to Do it', function (): void {
        $fixture = askFirstFixture(RoutinePermission::DoIt);
        $fixture['run']->update(['tool_modes' => ['get_task' => RoutinePermission::DoIt->value]]);
        actForGatewayRun($fixture);

        AgentGatewayServer::tool(connectionTool($fixture, 'cancel'), ['id' => 'A-1'])->assertOk();

        expect(proposedCall($fixture)->kind)->toBe(AgentApprovalKind::OutsideTool)
            ->and($fixture['server']->calls)->toBe([]);
    });
});
