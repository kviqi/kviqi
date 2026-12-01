<?php

use App\Actions\AgentRun\ListAgentRuns;
use App\Enums\AgentRunStatus;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\Conversation;
use App\Models\Task;

describe('ListAgentRuns action', function (): void {
    it('returns the agent runs newest first with their task, container, cost and times', function (): void {
        $fixture = agentTaskFixture();
        $older = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'task_id' => $fixture['task']->id,
            'status' => AgentRunStatus::Succeeded,
            'cost_usd' => 0.42,
        ]);
        AiRunAttempt::factory()->forRun($older)->finished()->create([
            'runtime_id' => $fixture['agent']->runtime_id,
            'started_at' => now()->subMinutes(5),
            'finished_at' => now()->subMinute(),
        ]);
        $newer = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'task_id' => $fixture['task']->id,
        ]);
        AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'task_id' => $fixture['task']->id]);

        $runs = app(ListAgentRuns::class)->handle($fixture['user'], $fixture['agent']);

        expect($runs->pluck('public_id')->all())->toBe([$newer->public_id, $older->public_id]);
        expect($runs[0]->is_active)->toBeTrue();
        expect($runs[0]->started_at)->toBeNull();
        expect($runs[0]->finished_at)->toBeNull();
        expect($runs[1]->task_public_id)->toBe($fixture['task']->public_id);
        expect($runs[1]->task_title)->toBe('Pick a database');
        expect($runs[1]->container_public_id)->toBe($fixture['container']->public_id);
        expect($runs[1]->container_name)->toBe($fixture['container']->name);
        expect($runs[1]->cost_usd)->toBe(0.42);
        expect($runs[1]->started_at)->not->toBeNull();
        expect($runs[1]->finished_at)->not->toBeNull();
    });

    it('leaves out runs on tasks the viewer cannot see and other people\'s conversation runs', function (): void {
        $fixture = hiddenMainContainerFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();
        $hiddenTask = Task::factory()->for($fixture['hidden'])->for($fixture['open'], 'status')->create();
        $makeRun = fn (array $attributes): AiRun => AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $agent->id,
            'requested_by' => $fixture['admin']->id,
            ...$attributes,
        ]);
        $onVisibleTask = $makeRun(['task_id' => $fixture['task']->id]);
        $makeRun(['task_id' => $hiddenTask->id]);
        $makeRun(['conversation_id' => Conversation::factory()->between($fixture['admin'], $agent->user)->create()->id]);
        $ownConversation = Conversation::factory()->between($fixture['member'], $agent->user)->create();
        $ownOnHiddenTask = $makeRun(['requested_by' => $fixture['member']->id, 'conversation_id' => $ownConversation->id, 'task_id' => $hiddenTask->id]);
        $makeRun(['task_id' => null]);
        $ownWithoutTask = $makeRun(['requested_by' => $fixture['member']->id, 'task_id' => null]);

        $runs = app(ListAgentRuns::class)->handle($fixture['member'], $agent)->keyBy('public_id');

        expect($runs->keys()->all())->toEqualCanonicalizing([$onVisibleTask->public_id, $ownOnHiddenTask->public_id, $ownWithoutTask->public_id]);
        expect($runs[$onVisibleTask->public_id]->container_public_id)->toBe($fixture['visible']->public_id);
        expect($runs[$ownOnHiddenTask->public_id]->task_public_id)->toBeNull();
        expect($runs[$ownOnHiddenTask->public_id]->container_name)->toBeNull();
    });

    it('shows a stack admin every run on the agent\'s tasks', function (): void {
        $fixture = hiddenMainContainerFixture();
        $agent = AiAgent::factory()->ownedBy($fixture['member'])->create();
        $run = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'agent_id' => $agent->id, 'task_id' => $fixture['task']->id]);

        $runs = app(ListAgentRuns::class)->handle($fixture['admin'], $agent);

        expect($runs->pluck('public_id')->all())->toBe([$run->public_id]);
        expect($runs[0]->container_public_id)->toBe($fixture['hidden']->public_id);
    });

    it('returns only the latest runs up to the limit', function (): void {
        $fixture = agentTaskFixture();
        $runs = AiRun::factory()->count(3)->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'task_id' => $fixture['task']->id,
        ]);

        $result = app(ListAgentRuns::class)->handle($fixture['user'], $fixture['agent'], limit: 2);

        expect($result->pluck('public_id')->all())->toBe([$runs[2]->public_id, $runs[1]->public_id]);
    });
});
