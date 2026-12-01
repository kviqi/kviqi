<?php

use App\Actions\AgentLane\ListAgentLaneRules;
use App\Actions\AgentRun\Helpers\MoveAgentRunTask;
use App\Actions\AgentRun\Helpers\ReadReviewVerdict;
use App\Actions\Container\Data\UpdateContainerData;
use App\Actions\Container\UpdateContainer;
use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\PullRequestReviewDecision;
use App\Enums\PullRequestState;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\TaskComment;
use App\Models\TaskPullRequest;

/**
 * Karl, a coding agent, and Rune, a code review agent on the same machine, on a board with the
 * lanes In progress, Ready for review and Testing between its open and done ones. Karl moves a
 * task he starts into In progress, listens there for tasks he is assigned to, and moves it into
 * Ready for review when done. Rune listens on Ready for review, moves an approved task into
 * Testing and sends one back to In progress for changes.
 *
 * @return array<string, mixed>
 */
function laneFixture(bool $withPullRequest = true): array
{
    $fixture = codingAgentFixture();
    $fixture['done']->update(['sort_order' => 4]);
    $fixture['in_progress'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'in_progress', 'name' => 'In progress', 'sort_order' => 1]);
    $fixture['ready'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'ready', 'name' => 'Ready for review', 'sort_order' => 2]);
    $fixture['testing'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'testing', 'name' => 'Testing', 'sort_order' => 3]);
    $fixture['karl'] = $fixture['agent'];
    $fixture['rune'] = AiAgent::factory()->ownedBy($fixture['user'], $fixture['karl']->runtime)->create(['kind' => AgentKind::CodeReview, 'name' => 'Rune']);

    saveAgentLanes($fixture, $fixture['karl'], ['listen_status_key' => 'in_progress', 'only_when_assigned' => true, 'start_status_key' => 'in_progress', 'done_status_key' => 'ready']);
    saveAgentLanes($fixture, $fixture['rune'], ['listen_status_key' => 'ready', 'done_status_key' => 'testing', 'changes_status_key' => 'in_progress']);

    if ($withPullRequest) {
        TaskPullRequest::factory()->create([
            'task_id' => $fixture['task']->id,
            'repository_id' => $fixture['repository']->id,
            'url' => 'https://github.com/acme/web/pull/7',
            'owner' => 'acme',
            'repo' => 'web',
            'number' => 7,
            'state' => PullRequestState::Open,
        ]);
    }

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 */
function moveTaskAs(array $fixture, string $statusKey): void
{
    test()->actingAs($fixture['user']);
    app(ChangeTaskStatus::class)->handle($fixture['task']->fresh(), ChangeTaskStatusData::from(['status_key' => $statusKey]), $fixture['user']);
}

/**
 * Finish the run the machine is working on, claiming the next queued one first if it has none.
 * A finish can also claim the next run, so the machine may already be working on it.
 *
 * @param  array<string, mixed>  $fixture
 */
function finishWorkingRun(array $fixture, string $summary): void
{
    syncAgentRuntime($fixture);
    $attempt = AiRunAttempt::query()->withoutGlobalScope('stack')->where('runtime_id', $fixture['karl']->runtime_id)->where('status', AgentRunStatus::Running)->sole();

    syncAgentRuntime($fixture, attempts: [[
        'attempt' => $attempt->public_id,
        'state' => AgentRunStatus::Succeeded->value,
        'summary' => $summary,
    ]]);
}

/**
 * @param  array<string, mixed>  $fixture
 */
function laneStatus(array $fixture): string
{
    return $fixture['task']->fresh()->status->key;
}

/**
 * @param  array<string, mixed>  $fixture
 */
function runsOf(array $fixture, AiAgent $agent): int
{
    return AiRun::query()->withoutGlobalScope('stack')->where('agent_id', $agent->id)->where('task_id', $fixture['task']->id)->count();
}

describe('agents working a board through lanes', function (): void {
    it('passes a task from the builder to the reviewer, back for changes, and on when approved', function (): void {
        $fixture = laneFixture();
        assignTaskToFixtureAgent($fixture);

        finishWorkingRun($fixture, 'Built it.');

        $review = AiRun::query()->withoutGlobalScope('stack')->where('agent_id', $fixture['rune']->id)->sole();
        expect(laneStatus($fixture))->toBe('ready')
            ->and(runsOf($fixture, $fixture['karl']))->toBe(1)
            ->and($review->requested_by)->toBe($fixture['user']->id)
            ->and($review->pull_request_url)->toBe('https://github.com/acme/web/pull/7')
            ->and($review->prompt)->toContain('Verdict: approve');

        finishWorkingRun($fixture, "Verdict: changes requested\n\nThe login check is missing.");

        $rework = AiRun::query()->withoutGlobalScope('stack')->where('agent_id', $fixture['karl']->id)->latest('id')->first();
        expect(laneStatus($fixture))->toBe('in_progress')
            ->and($review->fresh()->review_verdict)->toBe(PullRequestReviewDecision::ChangesRequested)
            ->and(runsOf($fixture, $fixture['karl']))->toBe(2)
            ->and($rework->prompt)->toContain('moved to In progress');

        finishWorkingRun($fixture, 'Added the check.');
        finishWorkingRun($fixture, "**Verdict:** approve\n\nLooks good.");

        expect(laneStatus($fixture))->toBe('testing')
            ->and(runsOf($fixture, $fixture['rune']))->toBe(2)
            ->and(runsOf($fixture, $fixture['karl']))->toBe(2);
    });

    it('stops sending a pull request back after the most rounds and leaves it for a person', function (): void {
        $fixture = laneFixture();
        assignTaskToFixtureAgent($fixture);
        finishWorkingRun($fixture, 'Built it.');

        foreach (range(1, MoveAgentRunTask::MAX_SEND_BACKS) as $round) {
            finishWorkingRun($fixture, 'Verdict: changes requested');
            finishWorkingRun($fixture, "Fixed round {$round}.");
        }

        finishWorkingRun($fixture, 'Verdict: changes requested');

        expect(laneStatus($fixture))->toBe('ready')
            ->and(runsOf($fixture, $fixture['karl']))->toBe(MoveAgentRunTask::MAX_SEND_BACKS + 1)
            ->and(AiRun::query()->withoutGlobalScope('stack')->where('task_id', $fixture['task']->id)->whereIn('status', [AgentRunStatus::Queued, AgentRunStatus::Running])->exists())->toBeFalse();
    });

    it('leaves the task when a review has no verdict', function (): void {
        $fixture = laneFixture();
        assignTaskToFixtureAgent($fixture);
        finishWorkingRun($fixture, 'Built it.');

        finishWorkingRun($fixture, 'Some thoughts, no verdict.');

        expect(laneStatus($fixture))->toBe('ready')
            ->and(AiRun::query()->withoutGlobalScope('stack')->where('agent_id', $fixture['rune']->id)->sole()->review_verdict)->toBeNull();
    });

    it('starts an agent that listens only when assigned only on tasks it is assigned to', function (): void {
        $fixture = laneFixture();

        moveTaskAs($fixture, 'in_progress');

        expect(runsOf($fixture, $fixture['karl']))->toBe(0);

        saveAgentLanes($fixture, $fixture['karl'], ['listen_status_key' => 'in_progress']);
        moveTaskAs($fixture, $fixture['open']->key);
        moveTaskAs($fixture, 'in_progress');

        expect(runsOf($fixture, $fixture['karl']))->toBe(1);
    });

    it('does not start an agent from its own move or while it is working on the task', function (): void {
        $fixture = laneFixture();
        assignTaskToFixtureAgent($fixture);

        syncAgentRuntime($fixture);
        moveTaskAs($fixture, $fixture['open']->key);
        moveTaskAs($fixture, 'in_progress');

        expect(laneStatus($fixture))->toBe('in_progress')
            ->and(runsOf($fixture, $fixture['karl']))->toBe(1);
    });

    it('has a reviewer say so instead of starting when the task has no pull request', function (): void {
        $fixture = laneFixture(withPullRequest: false);

        moveTaskAs($fixture, 'ready');

        expect(runsOf($fixture, $fixture['rune']))->toBe(0)
            ->and(TaskComment::query()->where('task_id', $fixture['task']->id)->where('user_id', $fixture['rune']->user_id)->sole()->body)
            ->toContain('no pull request I can review');
    });

    it('starts no agent when tasks move because the project\'s status set changed', function (): void {
        $fixture = laneFixture();
        $fixture['task']->update(['status_id' => $fixture['testing']->id]);
        $otherSet = StatusSet::factory()->create(['stack_id' => $fixture['stack']->id]);
        Status::factory()->for($otherSet)->active()->create(['key' => 'ready', 'name' => 'Testing', 'sort_order' => 0]);

        app(UpdateContainer::class)->handle($fixture['container']->fresh(), UpdateContainerData::validateAndCreate([
            'name' => $fixture['container']->name,
            'status_set_key' => $otherSet->key,
            'start_date' => null,
            'end_date' => null,
        ]), $fixture['user']);

        $rules = app(ListAgentLaneRules::class)->handle($fixture['container']->fresh())->keyBy('agent_name');
        expect(laneStatus($fixture))->toBe('ready')
            ->and(runsOf($fixture, $fixture['rune']))->toBe(0)
            ->and($rules['Rune']->listen_status_key)->toBe('ready')
            ->and($rules['Rune']->done_status_key)->toBeNull();
    });
});

describe('an agent without a lane rule', function (): void {
    it('moves a task it starts on into the first in-progress lane, unless it reviews code', function (): void {
        $fixture = laneFixture();
        $fixture['container']->agentLaneRules()->delete();

        $rules = app(ListAgentLaneRules::class)->handle($fixture['container']->fresh())->keyBy('agent_name');

        expect($rules['Frank']->is_default)->toBeTrue()
            ->and($rules['Frank']->start_status_key)->toBe('in_progress')
            ->and($rules['Frank']->listen_status_key)->toBeNull()
            ->and($rules['Rune']->start_status_key)->toBeNull();
    });
});

describe('saving a lane rule', function (): void {
    it('refuses a lane that is not in the project\'s set', function (): void {
        $fixture = laneFixture();

        expectValidationError(fn () => saveAgentLanes($fixture, $fixture['karl'], ['done_status_key' => 'nope']), 'done_status_key');
    });

    it('keeps a changes lane only for a code review agent', function (): void {
        $fixture = laneFixture();

        saveAgentLanes($fixture, $fixture['karl'], ['changes_status_key' => 'in_progress']);

        $rules = app(ListAgentLaneRules::class)->handle($fixture['container']->fresh())->keyBy('agent_name');
        expect($rules['Frank']->changes_status_key)->toBeNull()
            ->and($rules['Frank']->start_status_key)->toBeNull()
            ->and($rules['Rune']->changes_status_key)->toBe('in_progress');
    });

    it('refuses an agent from another stack', function (): void {
        $fixture = laneFixture();
        $stranger = agentTaskFixture()['agent'];

        expectValidationError(fn () => saveAgentLanes($fixture, $stranger, []), 'agent_public_id');
    });
});

describe('reading a review\'s verdict', function (): void {
    it('reads the first verdict line, however it is written', function (?string $review, ?PullRequestReviewDecision $verdict): void {
        expect(app(ReadReviewVerdict::class)->handle($review))->toBe($verdict);
    })->with([
        ['Verdict: approve', PullRequestReviewDecision::Approved],
        ["## Review\n**Verdict:** Approved\nNice.", PullRequestReviewDecision::Approved],
        ["Verdict: changes requested\nFix it.", PullRequestReviewDecision::ChangesRequested],
        ['I would approve this.', null],
        [null, null],
    ]);
});
