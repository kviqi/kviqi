<?php

use App\Actions\Container\Helpers\EnsureContainerNotDoneTaskLimit;
use App\Actions\SprintSeries\CarryOverSprintTasks;
use App\Actions\SprintSeries\CreateNextSprintInSeries;
use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CarryOverSprintTasksData;
use App\Actions\SprintSeries\Data\CreateNextSprintInSeriesData;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Jobs\CarryOverSprintTasksJob;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\Task;
use App\Models\Todo;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

describe('CarryOverSprintTasks action', function (): void {
    it('dispatches a job on the ai queue', function (): void {
        Bus::fake();

        $fixture = sprintSeriesFixture();

        $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
            'name' => 'Carry Over '.uniqid(),
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => 14,
            'first_sprint_name' => 'Sprint 1',
        ]));

        Date::setTestNow(CarbonImmutable::parse('2026-07-20'));

        $series = SprintSeries::where('public_id', $seriesData->public_id)->firstOrFail();
        $source = $series->latestSprint;
        $source->update(['end_date' => '2026-07-14']);

        $next = app(CreateNextSprintInSeries::class)->handle(
            $fixture['member'],
            $series,
            CreateNextSprintInSeriesData::from(['name' => 'Sprint 2']),
        );

        $result = app(CarryOverSprintTasks::class)->handle($fixture['member'], CarryOverSprintTasksData::from([
            'source_sprint_public_id' => $source->public_id,
            'target_sprint_public_id' => $next->public_id,
            'include_done' => false,
        ]));

        expect($result->job_id)->not->toBeEmpty();
        expect($result->queued_at)->not->toBeEmpty();

        Bus::assertDispatched(CarryOverSprintTasksJob::class, function (CarryOverSprintTasksJob $job) use ($source, $next, $fixture): bool {
            return $job->sourceContainerId === $source->id
                && $job->targetContainerId === Container::where('public_id', $next->public_id)->value('id')
                && $job->actorUserId === $fixture['member']->id
                && $job->includeDone === false
                && $job->queue === 'ai';
        });

        Date::setTestNow();
    });
});

describe('CarryOverSprintTasksJob', function (): void {
    it('moves non-done tasks to the target sprint', function (): void {
        $fixture = sprintSeriesFixture();
        $user = taskActorForStack($fixture['stack']);

        $source = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-14',
        ]);
        $source->users()->attach($user->id);

        $target = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-28',
        ]);
        $target->users()->attach($user->id);

        $openTaskModel = Task::factory()->create([
            'container_id' => $source->id,
            'status_id' => $fixture['open']->id,
        ]);

        Task::factory()->create([
            'container_id' => $source->id,
            'status_id' => $fixture['done']->id,
        ]);

        $job = new CarryOverSprintTasksJob(
            jobId: (string) Str::uuid(),
            sourceContainerId: $source->id,
            targetContainerId: $target->id,
            actorUserId: $user->id,
            includeDone: false,
        );

        app()->call([$job, 'handle']);

        $openTaskModel->refresh();
        expect($openTaskModel->container_id)->toBe($target->id);
        expect(Task::where('container_id', $source->id)->count())->toBe(1);
    });
});

/**
 * Two sprints in the fixture's stack that the returned stack admin can see.
 *
 * @param  array<string, mixed>  $fixture  from `sprintSeriesFixture()`
 * @return array{user: User, source: Container, target: Container}
 */
function carryOverSprints(array $fixture): array
{
    $user = taskActorForStack($fixture['stack']);
    $source = Container::factory()->sprint()->create([
        'stack_id' => $fixture['stack']->id,
        'status_set_id' => $fixture['set']->id,
        'start_date' => '2026-06-01',
        'end_date' => '2026-06-14',
    ]);
    $target = Container::factory()->sprint()->create([
        'stack_id' => $fixture['stack']->id,
        'status_set_id' => $fixture['set']->id,
        'start_date' => '2026-06-15',
        'end_date' => '2026-06-28',
    ]);

    return compact('user', 'source', 'target');
}

/**
 * @param  array{user: User, source: Container, target: Container}  $sprints
 */
function runCarryOverJob(array $sprints, bool $includeDone = false): void
{
    $job = new CarryOverSprintTasksJob(
        jobId: (string) Str::uuid(),
        sourceContainerId: $sprints['source']->id,
        targetContainerId: $sprints['target']->id,
        actorUserId: $sprints['user']->id,
        includeDone: $includeDone,
    );

    app()->call([$job, 'handle']);
}

describe('CarryOverSprintTasks visibility', function (): void {
    it('refuses a sprint the member cannot see', function (string $hiddenField): void {
        Bus::fake();
        $fixture = sprintSeriesFixture();
        $sprints = carryOverSprints($fixture);
        $sprints['source']->users()->attach($fixture['member']->id);
        $sprints['target']->users()->attach($fixture['member']->id);
        $hidden = $hiddenField === 'source_sprint_public_id' ? $sprints['source'] : $sprints['target'];
        $hidden->users()->detach($fixture['member']->id);
        $task = Task::factory()->create(['container_id' => $sprints['source']->id, 'status_id' => $fixture['open']->id]);

        expectValidationError(
            fn () => app(CarryOverSprintTasks::class)->handle($fixture['member'], CarryOverSprintTasksData::from([
                'source_sprint_public_id' => $sprints['source']->public_id,
                'target_sprint_public_id' => $sprints['target']->public_id,
                'include_done' => false,
            ])),
            $hiddenField,
        );

        Bus::assertNotDispatched(CarryOverSprintTasksJob::class);
        expect($task->fresh()->container_id)->toBe($sprints['source']->id);
    })->with(['source_sprint_public_id', 'target_sprint_public_id']);

    it('lets a member carry over between invited sprints they belong to', function (): void {
        Bus::fake();
        $fixture = sprintSeriesFixture();
        $sprints = carryOverSprints($fixture);
        $sprints['source']->users()->attach($fixture['member']->id);
        $sprints['target']->users()->attach($fixture['member']->id);

        app(CarryOverSprintTasks::class)->handle($fixture['member'], CarryOverSprintTasksData::from([
            'source_sprint_public_id' => $sprints['source']->public_id,
            'target_sprint_public_id' => $sprints['target']->public_id,
            'include_done' => false,
        ]));

        Bus::assertDispatched(CarryOverSprintTasksJob::class);
    });
});

describe('CarryOverSprintTasksJob families and failures', function (): void {
    it('moves an open parent together with its done subtask', function (): void {
        $fixture = sprintSeriesFixture();
        $sprints = carryOverSprints($fixture);
        $parent = Task::factory()->create(['container_id' => $sprints['source']->id, 'status_id' => $fixture['open']->id]);
        $doneSubtask = Task::factory()->create(['container_id' => $sprints['source']->id, 'status_id' => $fixture['done']->id, 'parent_task_id' => $parent->id, 'sort_order' => 3]);

        runCarryOverJob($sprints);

        expect($parent->fresh()->container_id)->toBe($sprints['target']->id);
        expect($doneSubtask->fresh()->container_id)->toBe($sprints['target']->id);
        expect($doneSubtask->fresh()->sort_order)->toBe(3);
    });

    it('leaves a done parent behind together with its open subtask', function (): void {
        $fixture = sprintSeriesFixture();
        $sprints = carryOverSprints($fixture);
        $parent = Task::factory()->create(['container_id' => $sprints['source']->id, 'status_id' => $fixture['done']->id]);
        $openSubtask = Task::factory()->create(['container_id' => $sprints['source']->id, 'status_id' => $fixture['open']->id, 'parent_task_id' => $parent->id]);

        runCarryOverJob($sprints);

        expect($parent->fresh()->container_id)->toBe($sprints['source']->id);
        expect($openSubtask->fresh()->container_id)->toBe($sprints['source']->id);
    });

    it('leaves tasks that cannot move and gives the actor one todo listing them', function (): void {
        $fixture = sprintSeriesFixture();
        $sprints = carryOverSprints($fixture);
        Task::factory()->count(EnsureContainerNotDoneTaskLimit::MAX_NOT_DONE_TASKS)->create([
            'container_id' => $sprints['target']->id,
            'status_id' => $fixture['open']->id,
        ]);
        $stuck = Task::factory()->count(2)->sequence(['title' => 'Stuck one'], ['title' => 'Stuck two'])->create([
            'container_id' => $sprints['source']->id,
            'status_id' => $fixture['open']->id,
        ]);
        $doneTask = Task::factory()->create(['container_id' => $sprints['source']->id, 'status_id' => $fixture['done']->id]);

        runCarryOverJob($sprints, includeDone: true);

        expect($stuck->map(fn (Task $task): int => $task->fresh()->container_id)->unique()->all())->toBe([$sprints['source']->id]);
        expect($doneTask->fresh()->container_id)->toBe($sprints['target']->id);

        $todos = Todo::query()->where('user_id', $sprints['user']->id)->get();
        expect($todos)->toHaveCount(1);
        expect($todos->first()->title)->toContain('2 tasks')->toContain($sprints['target']->name);
        expect($todos->first()->description)
            ->toContain('Stuck one ('.$stuck[0]->public_id.')')
            ->toContain('Stuck two ('.$stuck[1]->public_id.')')
            ->toContain('maximum of '.EnsureContainerNotDoneTaskLimit::MAX_NOT_DONE_TASKS.' active tasks')
            ->not->toContain($doneTask->public_id);
    });

    it('creates no todo when every task moves', function (): void {
        $fixture = sprintSeriesFixture();
        $sprints = carryOverSprints($fixture);
        Task::factory()->create(['container_id' => $sprints['source']->id, 'status_id' => $fixture['open']->id]);

        runCarryOverJob($sprints);

        expect(Todo::query()->where('user_id', $sprints['user']->id)->exists())->toBeFalse();
    });

    it('leaves nobody signed in after it runs', function (): void {
        $fixture = sprintSeriesFixture();
        $sprints = carryOverSprints($fixture);

        runCarryOverJob($sprints);

        expect(Auth::guard()->hasUser())->toBeFalse();
    });

    it('restores the user who was signed in before it ran', function (): void {
        $fixture = sprintSeriesFixture();
        $sprints = carryOverSprints($fixture);
        $this->actingAs($fixture['member']);

        runCarryOverJob($sprints);

        expect(Auth::id())->toBe($fixture['member']->id);
    });
});
