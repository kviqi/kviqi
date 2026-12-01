<?php

use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\TaskActivityEvent;
use App\Models\Status;
use App\Models\TaskActivityLog;

/**
 * `agentTaskFixture()` with an in-progress and a review status between its open and done ones.
 *
 * @return array<string, mixed>
 */
function agentBoardFixture(): array
{
    $fixture = agentTaskFixture();
    $fixture['done']->update(['sort_order' => 3]);
    $fixture['active'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'in_progress', 'name' => 'In progress', 'sort_order' => 1]);
    $fixture['review'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'review', 'name' => 'Review', 'sort_order' => 2]);

    return $fixture;
}

describe('an agent picking up a task', function (): void {
    it('moves the task to the first in-progress status', function (): void {
        $fixture = agentBoardFixture();
        assignTaskToFixtureAgent($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);

        syncAgentRuntime($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['active']->id);
    });

    it('moves the task to the start lane of the agent\'s rule', function (): void {
        $fixture = agentBoardFixture();
        saveAgentLanes($fixture, $fixture['agent'], ['start_status_key' => 'review']);
        assignTaskToFixtureAgent($fixture);

        syncAgentRuntime($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['review']->id);
    });

    it('never moves a task back', function (): void {
        $fixture = agentBoardFixture();
        $fixture['task']->update(['status_id' => $fixture['review']->id]);
        assignTaskToFixtureAgent($fixture);

        syncAgentRuntime($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['review']->id);
    });

    it('leaves the task when the agent\'s rule has no start lane', function (): void {
        $fixture = agentBoardFixture();
        saveAgentLanes($fixture, $fixture['agent'], []);
        assignTaskToFixtureAgent($fixture);

        syncAgentRuntime($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
    });

    it('leaves the task when the set has no in-progress status', function (): void {
        $fixture = agentTaskFixture();
        assignTaskToFixtureAgent($fixture);

        syncAgentRuntime($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
    });

    it('leaves the task when someone asks the agent in a comment', function (): void {
        $fixture = agentBoardFixture();
        app(CreateTaskComment::class)->handle($fixture['user'], $fixture['task'], CreateTaskCommentData::from([
            'body' => 'What do you think?',
            'mentioned_user_emails' => [$fixture['agent']->user->email],
        ]));

        syncAgentRuntime($fixture);

        expect($fixture['agent']->runs()->where('status', AgentRunStatus::Running)->exists())->toBeTrue()
            ->and($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
    });

    it('leaves the task for a code review agent', function (): void {
        $fixture = agentBoardFixture();
        $fixture['agent']->update(['kind' => AgentKind::CodeReview]);
        assignTaskToFixtureAgent($fixture);

        syncAgentRuntime($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['open']->id);
    });
});

describe('an agent finishing a task', function (): void {
    it('leaves the task where it is by default', function (): void {
        $fixture = agentBoardFixture();
        assignTaskToFixtureAgent($fixture);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use Postgres.');

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['active']->id);
    });

    it('moves the task to the done lane of the agent\'s rule', function (): void {
        $fixture = agentBoardFixture();
        saveAgentLanes($fixture, $fixture['agent'], ['start_status_key' => 'in_progress', 'done_status_key' => 'review']);
        assignTaskToFixtureAgent($fixture);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use Postgres.');

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['review']->id);
    });

    it('does not move the task to done when the run failed', function (): void {
        $fixture = agentBoardFixture();
        saveAgentLanes($fixture, $fixture['agent'], ['start_status_key' => 'in_progress', 'done_status_key' => 'review']);
        assignTaskToFixtureAgent($fixture);

        finishRun($fixture, AgentRunStatus::Failed, errorCode: 'claude_error');

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['active']->id);
    });
});

describe('the activity log of an agent\'s move', function (): void {
    it('names the agent and the person who started it', function (): void {
        $fixture = agentBoardFixture();
        saveAgentLanes($fixture, $fixture['agent'], ['start_status_key' => 'in_progress', 'done_status_key' => 'review']);
        assignTaskToFixtureAgent($fixture);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use Postgres.');

        $moves = TaskActivityLog::query()
            ->where('task_id', $fixture['task']->id)
            ->where('event', TaskActivityEvent::StatusChanged)
            ->orderBy('id')
            ->get(['user_id', 'on_behalf_of_user_id', 'to_status_id']);

        expect($moves->pluck('to_status_id')->all())->toBe([$fixture['active']->id, $fixture['review']->id])
            ->and($moves->pluck('user_id')->unique()->all())->toBe([$fixture['agent']->user_id])
            ->and($moves->pluck('on_behalf_of_user_id')->unique()->all())->toBe([$fixture['user']->id]);
    });

    it('names the signed-in person for a move they make', function (): void {
        $fixture = agentBoardFixture();
        $this->actingAs($fixture['user']);

        $fixture['task']->update(['status_id' => $fixture['active']->id]);

        $move = TaskActivityLog::query()->where('task_id', $fixture['task']->id)->where('event', TaskActivityEvent::StatusChanged)->sole();

        expect($move->user_id)->toBe($fixture['user']->id)
            ->and($move->on_behalf_of_user_id)->toBeNull();
    });
});
