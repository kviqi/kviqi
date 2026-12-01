<?php

use App\Actions\Agent\Data\UpdateAgentData;
use App\Actions\Agent\ListAgents;
use App\Actions\Agent\UpdateAgent;
use App\Actions\AgentRun\GetTaskAgentPanel;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;

/**
 * @param  array<string, mixed>|null  $usage
 */
function finishRunWithUsage(AiRun $run, ?array $usage): void
{
    $runtime = $run->runtime;
    $sync = fn (array $attempts = []): mixed => app(SyncRuntime::class)->handle($runtime, runtimeSyncData([
        'capabilities' => ['tools' => [['id' => 'pretend', 'version' => null]]],
        'attempts' => $attempts,
    ]));

    $attempt = $sync()->claims[0]->attempt;

    $sync([['attempt' => $attempt, 'state' => 'succeeded', 'summary' => 'Done', 'usage' => $usage]]);
}

describe('agent run cost', function (): void {
    it('gives a task the cost of its own runs only', function (): void {
        $fixture = taskFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $otherTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $attributes = ['stack_id' => $fixture['stack']->id, 'agent_id' => $agent->id, 'requested_by' => $fixture['user']->id, 'runtime_id' => $agent->runtime_id];

        finishRunWithUsage(AiRun::factory()->create([...$attributes, 'task_id' => $task->id]), ['total_cost_usd' => 0.25]);
        finishRunWithUsage(AiRun::factory()->create([...$attributes, 'task_id' => $task->id]), ['total_cost_usd' => 0.5]);
        finishRunWithUsage(AiRun::factory()->create([...$attributes, 'task_id' => $otherTask->id]), ['total_cost_usd' => 9]);

        $panel = app(GetTaskAgentPanel::class)->handle($fixture['user'], $task);

        expect(collect($panel->runs)->pluck('cost_usd')->sort()->values()->all())->toBe([0.25, 0.5]);
    });

    it('adds up what an agent has cost, even after a task is deleted', function (): void {
        $fixture = taskFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $otherAgent = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $attributes = ['stack_id' => $fixture['stack']->id, 'requested_by' => $fixture['user']->id];

        finishRunWithUsage(AiRun::factory()->create([...$attributes, 'agent_id' => $agent->id, 'runtime_id' => $agent->runtime_id, 'task_id' => $task->id]), ['total_cost_usd' => 1.5]);
        finishRunWithUsage(AiRun::factory()->create([...$attributes, 'agent_id' => $agent->id, 'runtime_id' => $agent->runtime_id, 'task_id' => null]), ['total_cost_usd' => 0.25]);
        finishRunWithUsage(AiRun::factory()->create([...$attributes, 'agent_id' => $otherAgent->id, 'runtime_id' => $otherAgent->runtime_id, 'task_id' => null]), ['total_cost_usd' => 7]);
        $task->delete();

        $agents = app(ListAgents::class)->handle($fixture['user'])->keyBy('public_id');

        expect($agents[$agent->public_id]->total_cost_usd)->toBe(1.75);
        expect($agents[$otherAgent->public_id]->total_cost_usd)->toBe(7.0);
    });

    it('keeps an agent\'s total when the agent is edited', function (): void {
        $fixture = taskFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create();

        finishRunWithUsage(AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $agent->id, 'requested_by' => $fixture['user']->id, 'runtime_id' => $agent->runtime_id, 'task_id' => null]), ['total_cost_usd' => 1.5]);

        $updated = app(UpdateAgent::class)->handle($fixture['user'], $agent, UpdateAgentData::from([
            'name' => $agent->name,
            'kind' => $agent->kind->value,
            'active' => true,
            'runtime_public_id' => $agent->runtime->public_id,
            'tool' => 'pretend',
        ]));

        expect($updated->total_cost_usd)->toBe(1.5);
    });

    it('counts nothing for a run with no cost or a value that makes no sense', function (mixed $usage): void {
        $fixture = taskFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $run = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $agent->id, 'requested_by' => $fixture['user']->id, 'runtime_id' => $agent->runtime_id, 'task_id' => null]);

        finishRunWithUsage($run, $usage);

        expect($run->fresh()->status->value)->toBe('succeeded');
        expect($run->fresh()->cost_usd)->toBeNull();
    })->with([
        'no usage' => [null],
        'no cost' => [['num_turns' => 1]],
        'not a number' => [['total_cost_usd' => 'lots']],
        'negative' => [['total_cost_usd' => -1]],
        'too large to store' => [['total_cost_usd' => 99999999]],
    ]);
});
