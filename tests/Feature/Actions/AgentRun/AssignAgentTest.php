<?php

use App\Actions\Agent\DeleteAgent;
use App\Actions\Agent\ListAssignableAgents;
use App\Actions\AgentRun\PostAgentRunResult;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\Task\CreateSubtask;
use App\Actions\Task\CreateTask;
use App\Actions\Task\Data\ContainerTaskData;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\DeleteTask;
use App\Actions\Task\SyncTaskAssignees;
use App\Actions\Task\UpdateTask;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;

/**
 * @param  array<string, mixed>  $fixture
 * @param  list<string>  $emails
 */
function syncAssignees(array $fixture, array $emails, ?User $actor = null): void
{
    app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
        'container_public_id' => $fixture['container']->public_id,
        'assignee_emails' => $emails,
    ]), $actor ?? $fixture['user']);
}

describe('assigning a task to an agent', function (): void {
    it('starts a run with what that kind of agent does', function (): void {
        $fixture = agentTaskFixture();

        syncAssignees($fixture, [$fixture['agent']->user->email]);

        $run = AiRun::query()->where('task_id', $fixture['task']->id)->sole();
        expect($run->agent_id)->toBe($fixture['agent']->id);
        expect($run->requested_by)->toBe($fixture['user']->id);
        expect($run->status)->toBe(AgentRunStatus::Queued);
        expect($run->prompt)->toBe(AgentKind::General->assignmentPrompt());
    });

    it('starts only one run when other assignees change later', function (): void {
        $fixture = agentTaskFixture();
        $email = $fixture['agent']->user->email;
        $fixture['container']->users()->attach($fixture['user']->id);

        syncAssignees($fixture, [$email]);
        syncAssignees($fixture, [$email, $fixture['user']->email]);

        expect(AiRun::query()->where('task_id', $fixture['task']->id)->count())->toBe(1);
    });

    it('cancels the run when the agent is removed', function (): void {
        $fixture = agentTaskFixture();

        syncAssignees($fixture, [$fixture['agent']->user->email]);
        syncAssignees($fixture, []);

        expect(AiRun::query()->where('task_id', $fixture['task']->id)->sole()->status)->toBe(AgentRunStatus::Cancelled);
    });

    it('refuses someone else\'s agent, and an inactive or revoked one', function (): void {
        $fixture = agentTaskFixture();
        $someoneElses = AiAgent::factory()->ownedBy(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create();
        $inactive = AiAgent::factory()->ownedBy($fixture['user'])->create(['active' => false]);
        $onRevokedMachine = AiAgent::factory()->ownedBy($fixture['user'])->create();
        $onRevokedMachine->runtime->update(['revoked_at' => now()]);

        foreach ([$someoneElses, $inactive, $onRevokedMachine] as $agent) {
            expectValidationError(fn () => syncAssignees($fixture, [$agent->user->email]), 'assignee_emails');
        }

        expect($fixture['task']->assignees()->count())->toBe(0);
        expect(AiRun::query()->where('task_id', $fixture['task']->id)->count())->toBe(0);
    });

    it('lets someone else change people while your agent stays assigned and working', function (): void {
        $fixture = agentTaskFixture();
        $colleague = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($colleague->id);
        $email = $fixture['agent']->user->email;

        syncAssignees($fixture, [$email]);
        syncAssignees($fixture, [$email, $colleague->email], $colleague);

        expect($fixture['task']->assignees()->count())->toBe(2);
        expect(AiRun::query()->where('task_id', $fixture['task']->id)->sole()->status)->toBe(AgentRunStatus::Queued);
    });

    it('starts the agent when the task is created, edited or given a subtask', function (): void {
        $fixture = agentTaskFixture();
        $email = $fixture['agent']->user->email;
        $countRuns = fn (string $publicId): int => AiRun::query()
            ->whereIn('task_id', Task::query()->where('public_id', $publicId)->select('id'))
            ->count();

        $created = app(CreateTask::class)->handle($fixture['user'], createTaskData($fixture['container'], ['assignee_emails' => [$email]]));
        expect($countRuns($created->public_id))->toBe(1);

        $subtask = app(CreateSubtask::class)->handle($fixture['task'], $fixture['user'], createSubtaskData(['assignee_emails' => [$email]]));
        expect($countRuns($subtask->public_id))->toBe(1);

        app(UpdateTask::class)->handle($fixture['task'], updateTaskData($fixture['task'], ['assignee_emails' => [$email]]), $fixture['user']);
        expect($countRuns($fixture['task']->public_id))->toBe(1);
    });

    it('offers only agents you can start', function (): void {
        $fixture = agentTaskFixture();
        AiAgent::factory()->ownedBy($fixture['user'])->create(['active' => false]);
        AiAgent::factory()->ownedBy(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create();

        $agents = app(ListAssignableAgents::class)->handle($fixture['user']);

        expect($agents->pluck('email')->all())->toBe([$fixture['agent']->user->email]);
        expect($agents->first()->is_agent)->toBeTrue();
    });

    it('shows on the task while the agent is working', function (): void {
        $fixture = agentTaskFixture();
        $isWorking = fn (): bool => ContainerTaskData::fromViewedContainer(
            $fixture['task']->fresh(),
            $fixture['container'],
            $fixture['open'],
            true,
            0,
        )->is_agent_working;

        expect($isWorking())->toBeFalse();

        syncAssignees($fixture, [$fixture['agent']->user->email]);
        expect($isWorking())->toBeTrue();

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use Postgres.');
        expect($isWorking())->toBeFalse();
    });
});

describe('an agent finishing its work', function (): void {
    it('comments its answer and tells you on For you, with no todo', function (): void {
        $fixture = agentTaskFixture();
        syncAssignees($fixture, [$fixture['agent']->user->email]);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use Postgres.');

        $comment = TaskComment::query()->where('task_id', $fixture['task']->id)->sole();
        expect($comment->body)->toBe('Use Postgres.');
        expect($comment->user_id)->toBe($fixture['agent']->user_id);

        expect(Todo::query()->where('user_id', $fixture['user']->id)->count())->toBe(0);
        expect($fixture['user']->notifications()->sole()->data['title'])->toBe('Frank finished Pick a database');
    });

    it('says so on the task when it fails', function (): void {
        $fixture = agentTaskFixture();
        syncAssignees($fixture, [$fixture['agent']->user->email]);

        finishRun($fixture, AgentRunStatus::Failed, errorCode: 'claude_error');

        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->sole()->body)->toContain('claude_error');
    });

    it('says so when the program restarted during the run', function (): void {
        $fixture = agentTaskFixture();
        syncAssignees($fixture, [$fixture['agent']->user->email]);
        $runtime = AiRuntime::query()->findOrFail($fixture['agent']->runtime_id);
        app(SyncRuntime::class)->handle($runtime, runtimeSyncData());

        app(SyncRuntime::class)->handle($runtime, runtimeSyncData(['fresh_start' => true, 'capacity' => 0]));

        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->sole()->body)->toContain('runtime_restarted');
    });

    it('stays quiet when the run was cancelled', function (): void {
        $fixture = agentTaskFixture();
        syncAssignees($fixture, [$fixture['agent']->user->email]);
        syncAssignees($fixture, []);

        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->count())->toBe(0);
        expect(Todo::query()->where('user_id', $fixture['user']->id)->count())->toBe(0);
    });

    it('does nothing for a run with no task', function (): void {
        $fixture = agentTaskFixture();
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'runtime_id' => $fixture['agent']->runtime_id,
            'task_id' => null,
        ]);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Done');

        expect($run->fresh()->status)->toBe(AgentRunStatus::Succeeded);
        expect(TaskComment::query()->where('user_id', $fixture['agent']->user_id)->count())->toBe(0);
    });
});

describe('keeping agent work tidy', function (): void {
    it('posts a result once, even when the report is sent again', function (): void {
        $fixture = agentTaskFixture();
        syncAssignees($fixture, [$fixture['agent']->user->email]);
        $runtime = AiRuntime::query()->findOrFail($fixture['agent']->runtime_id);
        $attempt = app(SyncRuntime::class)->handle($runtime, runtimeSyncData())->claims[0]->attempt;
        $report = runtimeSyncData(['attempts' => [['attempt' => $attempt, 'state' => 'succeeded', 'summary' => 'Use Postgres.']]]);

        app(SyncRuntime::class)->handle($runtime, $report);
        $second = app(SyncRuntime::class)->handle($runtime, $report);

        expect($second->attempts[0]->fenced)->toBeTrue();
        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->count())->toBe(1);
    });

    it('still comments when the task title is very long', function (): void {
        $fixture = agentTaskFixture();
        $fixture['task']->update(['title' => str_repeat('x', 255)]);
        syncAssignees($fixture, [$fixture['agent']->user->email]);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use Postgres.');

        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->sole()->body)->toBe('Use Postgres.');
    });

    it('does not fail the daemon when posting a result goes wrong', function (): void {
        $fixture = agentTaskFixture();
        syncAssignees($fixture, [$fixture['agent']->user->email]);
        $this->mock(PostAgentRunResult::class)->shouldReceive('handle')->andThrow(new RuntimeException('boom'));

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use Postgres.');

        expect(AiRun::query()->where('task_id', $fixture['task']->id)->sole()->status)->toBe(AgentRunStatus::Succeeded);
    });

    it('does not start a second run when one is already going', function (): void {
        $fixture = agentTaskFixture();
        syncAssignees($fixture, [$fixture['agent']->user->email]);

        $fixture['task']->assignees()->detach();
        syncAssignees($fixture, [$fixture['agent']->user->email]);

        expect(AiRun::query()->where('task_id', $fixture['task']->id)->count())->toBe(1);
    });

    it('stops an agent and takes it off its tasks when the agent is deleted', function (): void {
        $fixture = agentTaskFixture();
        syncAssignees($fixture, [$fixture['agent']->user->email]);

        app(DeleteAgent::class)->handle($fixture['agent']);

        expect(AiRun::query()->where('task_id', $fixture['task']->id)->sole()->status)->toBe(AgentRunStatus::Cancelled);
        expect($fixture['task']->assignees()->count())->toBe(0);
    });

    it('stops agents when a task or its parent is deleted', function (): void {
        $fixture = agentTaskFixture();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['parent_task_id' => $fixture['task']->id]);
        $email = $fixture['agent']->user->email;
        syncAssignees($fixture, [$email]);
        app(SyncTaskAssignees::class)->handle($subtask, SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [$email],
        ]), $fixture['user']);

        app(DeleteTask::class)->handle($fixture['task']);

        expect(AiRun::query()->whereIn('task_id', [$fixture['task']->id, $subtask->id])->pluck('status')->unique()->all())
            ->toBe([AgentRunStatus::Cancelled]);
    });
});
