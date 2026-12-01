<?php

use App\Actions\Agent\GetAgent;
use App\Actions\Agent\ListAgents;
use App\Enums\AgentRunStatus;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

describe('GetAgent action', function (): void {
    it('says an agent is working while one of its runs is queued or running', function (AgentRunStatus $status, bool $isWorking): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        AiRun::factory()->create(['stack_id' => $owner->stack_id, 'agent_id' => $agent->id, 'status' => AgentRunStatus::Succeeded]);
        AiRun::factory()->create(['stack_id' => $owner->stack_id, 'agent_id' => $agent->id, 'status' => $status]);

        expect(app(GetAgent::class)->handle($owner, $agent)->is_working)->toBe($isWorking);
        expect(app(ListAgents::class)->handle($owner)->sole()->is_working)->toBe($isWorking);
    })->with([
        'queued' => [AgentRunStatus::Queued, true],
        'running' => [AgentRunStatus::Running, true],
        'failed' => [AgentRunStatus::Failed, false],
        'cancelled' => [AgentRunStatus::Cancelled, false],
    ]);

    it('lets the owner and their stack admin view an agent, and no one else', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        $stackAdmin = User::factory()->stackAdmin()->create(['stack_id' => $owner->stack_id]);
        $otherMember = User::factory()->create(['stack_id' => $owner->stack_id]);
        $otherStackAdmin = User::factory()->stackAdmin()->create();

        expect(Gate::forUser($owner)->allows('view', $agent))->toBeTrue();
        expect(Gate::forUser($stackAdmin)->allows('view', $agent))->toBeTrue();
        expect(Gate::forUser($otherMember)->allows('view', $agent))->toBeFalse();
        expect(Gate::forUser($otherStackAdmin)->allows('view', $agent))->toBeFalse();
    });
});
