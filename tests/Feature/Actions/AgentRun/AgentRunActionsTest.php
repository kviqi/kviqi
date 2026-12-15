<?php

use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\AgentRun\CreateAgentRun;
use App\Actions\AgentRun\Data\CreateAgentRunData;
use App\Actions\AgentRun\GetAgentRun;
use App\Actions\AgentRun\ListTaskAgentRuns;
use App\Enums\AgentRunStatus;
use App\Events\StackWorkspaceChanged;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Facades\Event;

describe('CreateAgentRun action', function (): void {
    it('queues a run with a snapshot of the agent and task', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Fix the bug']);
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create(['name' => 'Coder']);

        $run = app(CreateAgentRun::class)->handle($fixture['user'], $task, CreateAgentRunData::from([
            'agent_public_id' => $agent->public_id,
            'prompt' => 'Please fix it',
        ]));

        $agent->update(['name' => 'Renamed']);
        $result = app(GetAgentRun::class)->handle($run);

        expect($result->status)->toBe(AgentRunStatus::Queued);
        expect($result->agent_name)->toBe('Coder');
        expect($result->requester_name)->toBe($fixture['user']->name);
        expect($result->requester_avatar_emoji)->toBeNull();
        expect($run->agent_snapshot['name'])->toBe('Coder');
        expect($run->context_snapshot['task']['title'])->toBe('Fix the bug');
        expect($run->requested_by)->toBe($fixture['user']->id);
        expect($run->runtime_id)->toBe($agent->runtime_id);
        expect($run->agent_snapshot['tool'])->toBe('pretend');
        expect($run->agent_snapshot['shared'])->toBeFalse();
    });

    it('tells the stack the run\'s task and agent, and that the agent started working', function (): void {
        $fixture = agentTaskFixture();
        Event::fake([StackWorkspaceChanged::class]);

        $result = app(CreateAgentRun::class)->handle($fixture['user'], $fixture['task'], CreateAgentRunData::from([
            'agent_public_id' => $fixture['agent']->public_id,
            'prompt' => 'Please fix it',
        ]));

        Event::assertDispatched(StackWorkspaceChanged::class, fn (StackWorkspaceChanged $event): bool => $event->broadcastWith() === [
            'task_public_id' => $fixture['task']->public_id,
            'agent_public_id' => $fixture['agent']->public_id,
            'subject' => 'agent_run',
            'public_id' => $result->public_id,
        ]);
        Event::assertDispatched(StackWorkspaceChanged::class, fn (StackWorkspaceChanged $event): bool => $event->broadcastWith() === [
            'agent_public_id' => $fixture['agent']->public_id,
            'subject' => 'agent_working',
            'public_id' => $fixture['agent']->public_id,
        ]);
        Event::assertNotDispatched(StackWorkspaceChanged::class, fn (StackWorkspaceChanged $event): bool => $event->subject === 'agent');
    });

    it('rejects an inactive agent, someone else\'s agent, a revoked machine and another stack', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $inactive = AiAgent::factory()->ownedBy($fixture['user'])->create(['active' => false]);
        $someoneElses = AiAgent::factory()->ownedBy(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create();
        $revoked = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $revoked->runtime->update(['revoked_at' => now()]);
        $foreign = AiAgent::factory()->create();

        foreach ([$inactive, $someoneElses, $revoked, $foreign] as $agent) {
            expectValidationError(
                fn () => app(CreateAgentRun::class)->handle($fixture['user'], $task, CreateAgentRunData::from([
                    'agent_public_id' => $agent->public_id,
                    'prompt' => 'Please fix it',
                ])),
                'agent_public_id',
            );
        }
    });

    it('keeps the thread up to the comment it was asked from, leaving out later replies', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $root = TaskComment::factory()->create(['task_id' => $task->id, 'user_id' => $colleague->id, 'body' => 'Postgres or MySQL?', 'created_at' => now()->subMinutes(3)]);
        $asked = TaskComment::factory()->reply($root)->create(['user_id' => $fixture['user']->id, 'body' => 'What do you think?', 'created_at' => now()->subMinutes(2)]);
        TaskComment::factory()->reply($root)->create(['user_id' => $colleague->id, 'body' => 'Later reply', 'created_at' => now()->subMinute()]);

        $run = app(CreateAgentRun::class)->handle($fixture['user'], $task, CreateAgentRunData::from([
            'agent_public_id' => $agent->public_id,
            'prompt' => 'Answer it',
        ]), $asked);

        expect($run->comment_id)->toBe($asked->id);
        expect(app(GetAgentRun::class)->handle($run)->comment_public_id)->toBe($asked->public_id);
        expect($run->context_snapshot['thread'])->toBe([
            ['author' => $colleague->name, 'body' => 'Postgres or MySQL?'],
            ['author' => $fixture['user']->name, 'body' => 'What do you think?'],
        ]);
    });

    it('rejects a comment from another task', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $otherTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $agent = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $comment = TaskComment::factory()->create(['task_id' => $otherTask->id, 'user_id' => $fixture['user']->id]);

        expectValidationError(
            fn () => app(CreateAgentRun::class)->handle($fixture['user'], $task, CreateAgentRunData::from([
                'agent_public_id' => $agent->public_id,
                'prompt' => 'Answer it',
            ]), $comment),
            'comment',
        );

        expect(AiRun::query()->where('task_id', $task->id)->count())->toBe(0);
    });
});

describe('ListTaskAgentRuns action', function (): void {
    it('returns only the runs on that task', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $run = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'task_id' => $task->id]);
        AiRun::factory()->create(['stack_id' => $fixture['stack']->id]);

        $result = app(ListTaskAgentRuns::class)->handle($task);

        expect($result->pluck('public_id')->all())->toBe([$run->public_id]);
    });
});

describe('CancelAgentRun action', function (): void {
    it('cancels a queued run', function (): void {
        $run = AiRun::factory()->create();

        Event::fake([StackWorkspaceChanged::class]);

        $result = app(CancelAgentRun::class)->handle($run);

        expect($result->status)->toBe(AgentRunStatus::Cancelled);
        Event::assertDispatched(StackWorkspaceChanged::class, fn (StackWorkspaceChanged $event): bool => $event->subject === 'agent_working'
            && $event->broadcastWith()['agent_public_id'] === $run->agent->public_id);
    });

    it('does not change a finished run', function (): void {
        $run = AiRun::factory()->create(['status' => AgentRunStatus::Succeeded]);

        $result = app(CancelAgentRun::class)->handle($run);

        expect($result->status)->toBe(AgentRunStatus::Succeeded);
    });
});
