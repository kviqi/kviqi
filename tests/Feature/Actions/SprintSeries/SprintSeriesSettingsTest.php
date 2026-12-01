<?php

use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Actions\SprintSeries\Data\UpdateSprintSeriesData;
use App\Actions\SprintSeries\DeleteSprintSeries;
use App\Actions\SprintSeries\ListSprintSeriesContainers;
use App\Actions\SprintSeries\UpdateSprintSeries;
use App\Enums\ContainerVisibility;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

/**
 * A series that started on 2026-07-01 with 14-day sprints, made by the fixture's member.
 *
 * @param  array{stack: Stack, member: User, set: StatusSet, open: Status, done: Status}  $fixture
 */
function settingsSprintSeries(array $fixture, string $name = 'Settings'): SprintSeries
{
    $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
        'name' => $name.' '.uniqid(),
        'status_set_key' => $fixture['set']->key,
        'start_date' => '2026-07-01',
        'length_days' => 14,
        'first_sprint_name' => 'Sprint 1',
    ]));

    return SprintSeries::where('public_id', $seriesData->public_id)->firstOrFail();
}

beforeEach(function (): void {
    Date::setTestNow(CarbonImmutable::parse('2026-07-02'));
});

afterEach(function (): void {
    Date::setTestNow();
});

describe('UpdateSprintSeries action', function (): void {
    it('renames the series and changes the length of sprints made from now on, leaving existing sprints as they are', function (): void {
        $fixture = sprintSeriesFixture();
        $series = settingsSprintSeries($fixture);
        $sprint = $series->latestSprint;

        $result = app(UpdateSprintSeries::class)->handle($series, UpdateSprintSeriesData::from([
            'name' => 'Renamed '.uniqid(),
            'length_days' => 7,
        ]));

        expect($result->length_days)->toBe(7)
            ->and($series->fresh()->name)->toBe($result->name)
            ->and($series->fresh()->status_set_id)->toBe($fixture['set']->id)
            ->and($sprint->fresh()->end_date->toDateString())->toBe('2026-07-14');
    });

    it('keeps the length and status set when they are left out', function (): void {
        $fixture = sprintSeriesFixture();
        $series = settingsSprintSeries($fixture);

        app(UpdateSprintSeries::class)->handle($series, UpdateSprintSeriesData::from(['name' => 'Only a name '.uniqid()]));

        expect($series->fresh()->length_days)->toBe(14)
            ->and($series->fresh()->status_set_id)->toBe($fixture['set']->id);
    });

    it('refuses a name another series in the stack has', function (): void {
        $fixture = sprintSeriesFixture();
        $series = settingsSprintSeries($fixture);
        $other = settingsSprintSeries($fixture, 'Other');

        expect(fn () => app(UpdateSprintSeries::class)->handle($series, UpdateSprintSeriesData::from(['name' => $other->name])))
            ->toThrow(ValidationException::class, 'A sprint series with this name already exists.');
    });

    it('validates the sprint length', function (int $lengthDays): void {
        expect(fn () => UpdateSprintSeriesData::validateAndCreate(['name' => 'Series', 'length_days' => $lengthDays]))
            ->toThrow(ValidationException::class);
    })->with([0, 366]);

    it('moves sprints that have not ended to a new status set, and leaves ended sprints and the backlog alone', function (): void {
        $fixture = sprintSeriesFixture();
        $series = settingsSprintSeries($fixture);
        $running = $series->latestSprint;
        $backlog = $series->backlogContainer;
        $backlogSetId = $backlog->status_set_id;
        $ended = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
            'series_sequence' => 0,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-14',
        ]);
        $newSet = StatusSet::factory()->create(['stack_id' => $fixture['stack']->id]);
        Status::factory()->for($newSet)->open()->create(['name' => 'Something else', 'sort_order' => 0]);
        $sameName = Status::factory()->for($newSet)->open()->create(['name' => $fixture['open']->name, 'sort_order' => 1]);
        $runningTask = Task::factory()->create(['container_id' => $running->id, 'status_id' => $fixture['open']->id]);
        $endedTask = Task::factory()->create(['container_id' => $ended->id, 'status_id' => $fixture['open']->id]);

        $result = app(UpdateSprintSeries::class)->handle($series, UpdateSprintSeriesData::from([
            'name' => $series->name,
            'status_set_key' => $newSet->key,
        ]));

        expect($result->status_set->key)->toBe($newSet->key)
            ->and($running->fresh()->status_set_id)->toBe($newSet->id)
            ->and($runningTask->fresh()->status_id)->toBe($sameName->id)
            ->and($ended->fresh()->status_set_id)->toBe($fixture['set']->id)
            ->and($endedTask->fresh()->status_id)->toBe($fixture['open']->id)
            ->and($backlog->fresh()->status_set_id)->toBe($backlogSetId);
    });

    it('refuses a status set from another stack', function (): void {
        $fixture = sprintSeriesFixture();
        $series = settingsSprintSeries($fixture);
        $foreignSet = StatusSet::factory()->create(['stack_id' => Stack::factory()->create()->id]);

        expect(fn () => app(UpdateSprintSeries::class)->handle($series, UpdateSprintSeriesData::from([
            'name' => $series->name,
            'status_set_key' => $foreignSet->key,
        ])))->toThrow(ValidationException::class, 'The selected status set is invalid.');

        expect($series->fresh()->status_set_id)->toBe($fixture['set']->id);
    });
});

describe('ListSprintSeriesContainers action', function (): void {
    it('lists the backlog first, then sprints newest first, counting their tasks and placed tasks', function (): void {
        $fixture = sprintSeriesFixture();
        $series = settingsSprintSeries($fixture);
        $first = $series->latestSprint;
        $second = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
            'series_sequence' => 2,
            'start_date' => '2026-07-15',
            'end_date' => '2026-07-28',
        ]);
        $elsewhere = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        Task::factory()->count(2)->create(['container_id' => $first->id, 'status_id' => $fixture['open']->id]);
        $placed = Task::factory()->create(['container_id' => $elsewhere->id, 'status_id' => $fixture['open']->id]);
        TaskContainerPlacement::factory()->for($placed)->for($first)->for($fixture['open'], 'status')->create();
        Task::factory()->create(['container_id' => $second->id, 'status_id' => $fixture['open']->id])->delete();

        $containers = app(ListSprintSeriesContainers::class)->handle($series, $fixture['member'])->all();

        expect(array_map(fn ($container) => $container->public_id, $containers))
            ->toBe([$series->backlogContainer->public_id, $second->public_id, $first->public_id])
            ->and($containers[0]->is_backlog)->toBeTrue()
            ->and($containers[0]->can_open)->toBeTrue()
            ->and($containers[0]->task_count)->toBe(0)
            ->and($containers[1]->can_open)->toBeFalse()
            ->and($containers[1]->task_count)->toBe(0)
            ->and($containers[2]->can_open)->toBeTrue()
            ->and($containers[2]->task_count)->toBe(3)
            ->and($containers[2]->start_date)->toBe('2026-07-01');
    });

    it('lets a stack admin open every container, and another member only the ones they can see', function (): void {
        $fixture = sprintSeriesFixture();
        $series = settingsSprintSeries($fixture);
        $sprint = $series->latestSprint;
        $sprint->update(['visibility' => ContainerVisibility::Stack]);
        $outsider = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);

        $forOutsider = app(ListSprintSeriesContainers::class)->handle($series, $outsider)->all();
        $forAdmin = app(ListSprintSeriesContainers::class)->handle($series, $admin)->all();

        $outsiderSprint = collect($forOutsider)->firstWhere('public_id', $sprint->public_id);
        $outsiderBacklog = collect($forOutsider)->firstWhere('public_id', $series->backlogContainer->public_id);

        expect($outsiderSprint->can_open)->toBeTrue()
            ->and($outsiderBacklog->can_open)->toBeFalse()
            ->and(collect($forAdmin)->every(fn ($container): bool => $container->can_open))->toBeTrue();
    });
});

describe('DeleteSprintSeries refusal', function (): void {
    it('names the backlog and sprints that still have tasks', function (): void {
        $fixture = sprintSeriesFixture();
        $series = settingsSprintSeries($fixture);
        $sprint = $series->latestSprint;
        $backlog = $series->backlogContainer;
        Task::factory()->create(['container_id' => $sprint->id, 'status_id' => $fixture['open']->id]);
        Task::factory()->create(['container_id' => $backlog->id, 'status_id' => $backlog->statusSet->statuses()->firstOrFail()->id]);

        expect(fn () => app(DeleteSprintSeries::class)->handle($series))
            ->toThrow(ValidationException::class, "These still have tasks: {$backlog->name}, {$sprint->name}.");

        expect(SprintSeries::find($series->id))->not->toBeNull();
    });
});
