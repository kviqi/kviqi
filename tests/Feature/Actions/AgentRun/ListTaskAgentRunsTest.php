<?php

use App\Actions\AgentRun\ListTaskAgentRuns;
use App\Enums\AgentRunStatus;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRunEvent;

/**
 * @param  array<string, mixed>  $payload
 */
function storeRunEvent(AiRunAttempt $attempt, int $seq, string $type, array $payload): void
{
    AiRunEvent::query()->insert([
        'stack_id' => $attempt->stack_id,
        'run_id' => $attempt->run_id,
        'attempt_id' => $attempt->id,
        'seq' => $seq,
        'type' => $type,
        'payload' => json_encode($payload),
        'created_at' => now(),
    ]);
}

describe('ListTaskAgentRuns action', function (): void {
    it('gives a finished run its agent, answer, times and cost for the task feed', function (): void {
        $fixture = agentTaskFixture();
        $fixture['agent']->user->forceFill(['avatar_emoji' => '🦊'])->save();
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'task_id' => $fixture['task']->id,
            'agent_snapshot' => ['name' => 'Frank'],
            'prompt' => 'Compare Postgres and MySQL',
            'status' => AgentRunStatus::Succeeded,
            'summary' => 'Postgres, short version.',
            'cost_usd' => 0.12,
        ]);
        $attempt = AiRunAttempt::factory()->forRun($run)->finished()->create([
            'runtime_id' => $fixture['agent']->runtime_id,
            'started_at' => now()->subMinutes(3),
            'finished_at' => now()->subMinute(),
        ]);
        storeRunEvent($attempt, 1, 'progress.updated', ['percent' => 50, 'text' => 'Reading docs']);
        storeRunEvent($attempt, 2, 'agent.message.completed', ['text' => 'Go with Postgres.']);

        $result = app(ListTaskAgentRuns::class)->handle($fixture['task'])->sole();

        expect($result->agent_name)->toBe('Frank');
        expect($result->agent_public_id)->toBe($fixture['agent']->public_id);
        expect($result->agent_avatar_emoji)->toBe('🦊');
        expect($result->prompt)->toBe('Compare Postgres and MySQL');
        expect($result->answer)->toBe('Go with Postgres.');
        expect($result->started_at)->toBe($attempt->started_at->toIso8601String());
        expect($result->finished_at)->toBe($attempt->finished_at->toIso8601String());
        expect($result->cost_usd)->toBe(0.12);
        expect($result->progress_text)->toBeNull();
        expect($result->progress_percent)->toBeNull();
    });

    it('falls back to the summary for the answer of a succeeded run without a message', function (): void {
        $fixture = agentTaskFixture();
        AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'task_id' => $fixture['task']->id,
            'status' => AgentRunStatus::Succeeded,
            'summary' => 'Done.',
        ]);
        AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'task_id' => $fixture['task']->id,
            'status' => AgentRunStatus::Failed,
            'summary' => 'Could not reach the repository.',
        ]);

        $results = app(ListTaskAgentRuns::class)->handle($fixture['task']);

        expect($results->pluck('answer')->all())->toBe([null, 'Done.']);
    });

    it('gives an active run its latest progress and no finish time', function (): void {
        $fixture = agentTaskFixture();
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'task_id' => $fixture['task']->id,
            'status' => AgentRunStatus::Running,
        ]);
        $attempt = AiRunAttempt::factory()->forRun($run)->create(['runtime_id' => $fixture['agent']->runtime_id]);
        storeRunEvent($attempt, 1, 'progress.updated', ['percent' => 25, 'text' => 'Cloning']);
        storeRunEvent($attempt, 2, 'progress.updated', ['percent' => 60.4, 'text' => 'Running tests']);
        storeRunEvent($attempt, 3, 'git.fetching', ['repository' => 'acme/web']);

        $result = app(ListTaskAgentRuns::class)->handle($fixture['task'])->sole();

        expect($result->is_active)->toBeTrue();
        expect($result->progress_text)->toBe('Running tests');
        expect($result->progress_percent)->toBe(60);
        expect($result->started_at)->not->toBeNull();
        expect($result->finished_at)->toBeNull();
        expect($result->answer)->toBeNull();
    });

    it('ends a run cancelled before it started when it was cancelled', function (): void {
        $fixture = agentTaskFixture();
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'task_id' => $fixture['task']->id,
            'status' => AgentRunStatus::Cancelled,
        ]);

        $result = app(ListTaskAgentRuns::class)->handle($fixture['task'])->sole();

        expect($result->started_at)->toBeNull();
        expect($result->finished_at)->toBe($run->updated_at->toIso8601String());
    });
});
