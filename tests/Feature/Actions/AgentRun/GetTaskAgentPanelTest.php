<?php

use App\Actions\AgentRun\GetTaskAgentPanel;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;

describe('GetTaskAgentPanel action', function (): void {
    it('returns the task runs and only the agents the person can start', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $active = AiAgent::factory()->ownedBy($fixture['user'])->create();
        AiAgent::factory()->create(['stack_id' => $fixture['stack']->id]);
        AiAgent::factory()->ownedBy($fixture['user'])->create(['active' => false]);
        AiAgent::factory()->create();
        $onRevokedMachine = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $onRevokedMachine->runtime->update(['revoked_at' => now()]);
        $run = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'task_id' => $task->id, 'agent_id' => $active->id]);

        $panel = app(GetTaskAgentPanel::class)->handle($fixture['user'], $task, withAgents: true);

        expect(collect($panel->agents)->pluck('public_id')->all())->toBe([$active->public_id]);
        expect(collect($panel->runs)->pluck('public_id')->all())->toBe([$run->public_id]);
    });

    it('leaves the agents out unless they are asked for', function (): void {
        $fixture = agentTaskFixture();
        $run = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'task_id' => $fixture['task']->id, 'agent_id' => $fixture['agent']->id]);

        $panel = app(GetTaskAgentPanel::class)->handle($fixture['user'], $fixture['task']);

        expect($panel->agents)->toBeNull();
        expect(collect($panel->runs)->pluck('public_id')->all())->toBe([$run->public_id]);
    });
});
