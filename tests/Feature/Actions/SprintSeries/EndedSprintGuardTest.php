<?php

use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Actions\SprintSeries\DeleteSprintSeries;
use App\Actions\Task\AttachTaskToContainer;
use App\Actions\Task\CreateTask;
use App\Actions\Task\Data\AttachTaskToContainerData;
use App\Actions\Task\UpdateTask;
use App\Models\Bookmark;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskContainerPlacement;
use App\Models\Todo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

describe('ended sprint task guards', function (): void {
    it('blocks creating a task in an ended sprint', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-20'));

        $fixture = sprintSeriesFixture();
        $user = taskActorForStack($fixture['stack']);

        $sprint = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-14',
        ]);
        $sprint->users()->attach($user->id);

        expect(fn () => app(CreateTask::class)->handle($user, createTaskData($sprint, [
            'title' => 'Too Late '.uniqid(),
        ])))->toThrow(ValidationException::class);

        Date::setTestNow();
    });

    it('blocks moving a task into an ended sprint', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-20'));

        $fixture = sprintSeriesFixture();
        $user = taskActorForStack($fixture['stack']);

        $active = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $active->users()->attach($user->id);

        $endedSprint = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-14',
        ]);
        $endedSprint->users()->attach($user->id);

        $task = Task::factory()->create([
            'container_id' => $active->id,
            'status_id' => $fixture['open']->id,
        ]);

        expect(fn () => app(UpdateTask::class)->handle(
            $task,
            updateTaskData($task, ['container_public_id' => $endedSprint->public_id]),
            $user,
        ))->toThrow(ValidationException::class);

        Date::setTestNow();
    });

    it('allows updating a task that already lives in an ended sprint', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-20'));

        $fixture = sprintSeriesFixture();
        $user = taskActorForStack($fixture['stack']);

        $endedSprint = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-14',
        ]);
        $endedSprint->users()->attach($user->id);

        $task = Task::factory()->create([
            'container_id' => $endedSprint->id,
            'status_id' => $fixture['open']->id,
            'title' => 'Existing',
        ]);

        $result = app(UpdateTask::class)->handle(
            $task,
            updateTaskData($task, ['title' => 'Updated Title']),
            $user,
        );

        expect($result->title)->toBe('Updated Title');

        Date::setTestNow();
    });

    it('blocks attaching a secondary placement to an ended sprint', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-20'));

        $fixture = sprintSeriesFixture();
        $user = taskActorForStack($fixture['stack']);
        $secondary = secondaryTaskContainerFixture($fixture['stack']);
        $secondary['container']->users()->attach($user->id);

        $main = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $main->users()->attach($user->id);

        $endedSprint = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-14',
        ]);
        $endedSprint->users()->attach($user->id);

        $task = Task::factory()->create([
            'container_id' => $main->id,
            'status_id' => $fixture['open']->id,
        ]);

        expect(fn () => app(AttachTaskToContainer::class)->handle(
            $task,
            AttachTaskToContainerData::from([
                'container_public_id' => $endedSprint->public_id,
                'status_key' => null,
            ]),
            $user,
        ))->toThrow(ValidationException::class);

        Date::setTestNow();
    });
});

/**
 * A sprint series created by the fixture's member, with its first sprint and backlog.
 *
 * @param  array<string, mixed>  $fixture  from `sprintSeriesFixture()`
 */
function deletableSprintSeries(array $fixture): SprintSeries
{
    $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
        'name' => 'Delete '.uniqid(),
        'status_set_key' => $fixture['set']->key,
        'start_date' => '2026-07-01',
        'length_days' => 14,
        'first_sprint_name' => null,
    ]));

    return SprintSeries::where('public_id', $seriesData->public_id)->firstOrFail();
}

describe('DeleteSprintSeries action', function (): void {
    it('blocks delete when linked sprint containers have tasks', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-02'));

        $fixture = sprintSeriesFixture();
        $user = taskActorForStack($fixture['stack']);

        $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
            'name' => 'Delete Block '.uniqid(),
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => 14,
            'first_sprint_name' => null,
        ]));

        $series = SprintSeries::where('public_id', $seriesData->public_id)->firstOrFail();
        $sprint = $series->latestSprint;
        $sprint->users()->attach($user->id);

        app(CreateTask::class)->handle($user, createTaskData($sprint, [
            'title' => 'Blocker '.uniqid(),
        ]));

        expect(fn () => app(DeleteSprintSeries::class)->handle($series))
            ->toThrow(ValidationException::class);

        Date::setTestNow();
    });
    it('deletes a series whose sprints hold only deleted tasks, and removes those tasks and bookmarks of its sprints for good', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-02'));
        $fixture = sprintSeriesFixture();
        $series = deletableSprintSeries($fixture);
        $sprint = $series->latestSprint;
        $parent = Task::factory()->create(['container_id' => $sprint->id, 'status_id' => $fixture['open']->id]);
        $subtask = Task::factory()->create(['container_id' => $sprint->id, 'status_id' => $fixture['open']->id, 'parent_task_id' => $parent->id]);
        $backlogTask = Task::factory()->create(['container_id' => $series->backlogContainer->id, 'status_id' => $fixture['open']->id]);
        TaskComment::factory()->create(['task_id' => $parent->id, 'user_id' => $fixture['member']->id]);
        Todo::factory()->create(['task_id' => $parent->id, 'user_id' => $fixture['member']->id]);
        $bookmark = Bookmark::factory()->of($fixture['member'], $sprint)->create();
        foreach ([$subtask, $parent, $backlogTask] as $task) {
            $task->delete();
        }

        app(DeleteSprintSeries::class)->handle($series);

        expect(SprintSeries::find($series->id))->toBeNull();
        expect(Container::withTrashed()->find($sprint->id))->toBeNull();
        expect(Task::withTrashed()->whereKey([$parent->id, $subtask->id, $backlogTask->id])->exists())->toBeFalse();
        expect(Bookmark::query()->whereKey($bookmark->id)->exists())->toBeFalse();

        Date::setTestNow();
    });

    it('deletes a series whose sprint holds only a deleted placement and keeps the placed task', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-02'));
        $fixture = sprintSeriesFixture();
        $series = deletableSprintSeries($fixture);
        $elsewhere = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $task = Task::factory()->create(['container_id' => $elsewhere->id, 'status_id' => $fixture['open']->id]);
        $placement = TaskContainerPlacement::factory()->for($task)->for($series->latestSprint)->for($fixture['open'], 'status')->create();
        $placement->delete();

        app(DeleteSprintSeries::class)->handle($series);

        expect(SprintSeries::find($series->id))->toBeNull();
        expect(TaskContainerPlacement::withTrashed()->find($placement->id))->toBeNull();
        expect($task->fresh())->not->toBeNull();

        Date::setTestNow();
    });

    it('blocks delete when a sprint still holds a live secondary placement', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-02'));
        $fixture = sprintSeriesFixture();
        $series = deletableSprintSeries($fixture);
        $elsewhere = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $task = Task::factory()->create(['container_id' => $elsewhere->id, 'status_id' => $fixture['open']->id]);
        TaskContainerPlacement::factory()->for($task)->for($series->latestSprint)->for($fixture['open'], 'status')->create();

        expect(fn () => app(DeleteSprintSeries::class)->handle($series))->toThrow(ValidationException::class);
        expect(SprintSeries::find($series->id))->not->toBeNull();

        Date::setTestNow();
    });
});
