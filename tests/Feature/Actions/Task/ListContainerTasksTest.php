<?php

use App\Actions\Container\Data\ContainerSummaryData;
use App\Actions\Container\Data\ContainerTaskFilterData;
use App\Actions\Container\Helpers\EnsureContainerNotDoneTaskLimit;
use App\Actions\Task\CreateTask;
use App\Actions\Task\ListContainerTasks;
use App\Enums\TaskPriority;
use App\Models\Stack;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskContainerPlacement;
use App\Models\Team;
use Illuminate\Validation\ValidationException;

describe('ListContainerTasks action', function (): void {
    it('lists main and secondary tasks with viewed and main status context', function (): void {
        $main = secondaryTaskContainerFixture();
        $secondary = secondaryTaskContainerFixture();
        $mainTask = Task::factory()->for($secondary['container'])->for($secondary['open'], 'status')->create(['sort_order' => 0]);
        $secondaryTask = Task::factory()->for($main['container'])->for($main['done'], 'status')->create();
        TaskContainerPlacement::factory()->for($secondaryTask)->for($secondary['container'])->for($secondary['done'], 'status')->create(['sort_order' => 1]);

        $rowsByPublicId = collect(app(ListContainerTasks::class)->handle($secondary['container'], boardViewer(), false, true)->all())->keyBy('public_id');

        expect($rowsByPublicId->get($mainTask->public_id)->is_main_container)->toBeTrue();
        expect($rowsByPublicId->get($mainTask->public_id)->viewed_status->key)->toBe($secondary['open']->key);

        expect($rowsByPublicId->get($secondaryTask->public_id)->is_main_container)->toBeFalse();
        expect($rowsByPublicId->get($secondaryTask->public_id)->main_container->public_id)->toBe($main['container']->public_id);
        expect($rowsByPublicId->get($secondaryTask->public_id)->main_status->key)->toBe($main['done']->key);
        expect($rowsByPublicId->get($secondaryTask->public_id)->viewed_status->key)->toBe($secondary['done']->key);
    });

    it('excludes subtasks from main container rows when include_subtasks is false', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        $rowsByPublicId = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer(), false)->all())->keyBy('public_id');

        expect($rowsByPublicId->has($parent->public_id))->toBeTrue();
        expect($rowsByPublicId->get($parent->public_id)->subtasks_count)->toBe(1);
        expect($rowsByPublicId->count())->toBe(1);
    });

    it('includes subtasks as flat main rows with parent metadata when include_subtasks is true', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Parent task']);
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        $rowsByPublicId = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer(), true, true)->all())->keyBy('public_id');

        expect($rowsByPublicId->get($subtask->public_id)->is_subtask)->toBeTrue();
        expect($rowsByPublicId->get($subtask->public_id)->parent?->public_id)->toBe($parent->public_id);
        expect($rowsByPublicId->get($subtask->public_id)->parent?->title)->toBe('Parent task');
        expect($rowsByPublicId->get($parent->public_id)->is_subtask)->toBeFalse();
        expect($rowsByPublicId->get($parent->public_id)->parent)->toBeNull();
    });

    it('excludes done tasks by default and includes them when include_done is true', function (): void {
        $fixture = taskFixture();
        $openTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $doneTask = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create();

        $defaultRows = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all())->keyBy('public_id');
        $includingDoneRows = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer(), false, true)->all())->keyBy('public_id');

        expect($defaultRows->has($openTask->public_id))->toBeTrue();
        expect($defaultRows->has($doneTask->public_id))->toBeFalse();
        expect($includingDoneRows->has($openTask->public_id))->toBeTrue();
        expect($includingDoneRows->has($doneTask->public_id))->toBeTrue();
    });

    it('includes closed tasks when done tasks are hidden', function (): void {
        $fixture = taskFixture();
        $closed = Status::factory()->for($fixture['set'])->closed()->create(['sort_order' => 2]);
        $closedTask = Task::factory()->for($fixture['container'])->for($closed, 'status')->create();

        $rows = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all())->keyBy('public_id');

        expect($rows->has($closedTask->public_id))->toBeTrue();
    });

    it('returns all tasks without pagination', function (): void {
        $fixture = taskFixture();

        Task::factory()->count(30)->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->count())->toBe(30);
    });

    it('includes secondary subtask rows with parent metadata and viewed status', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $team = secondaryTaskContainerFixture($stack);
        Task::factory()->for($team['container'])->for($team['open'], 'status')->create();
        $parent = Task::factory()->for($main['container'])->for($main['open'], 'status')->create(['title' => 'Ads parent']);
        $subtask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        TaskContainerPlacement::factory()->for($subtask)->for($team['container'])->for($team['done'], 'status')->create(['sort_order' => 0]);

        $rowsByPublicId = collect(app(ListContainerTasks::class)->handle($team['container'], boardViewer(), false, true)->all())->keyBy('public_id');

        expect($rowsByPublicId->has($parent->public_id))->toBeFalse();
        expect($rowsByPublicId->get($subtask->public_id)->is_subtask)->toBeTrue();
        expect($rowsByPublicId->get($subtask->public_id)->is_main_container)->toBeFalse();
        expect($rowsByPublicId->get($subtask->public_id)->parent?->public_id)->toBe($parent->public_id);
        expect($rowsByPublicId->get($subtask->public_id)->viewed_status->key)->toBe($team['done']->key);
    });

    describe('comments_count', function (): void {
        it('returns the count of non-deleted roots and replies', function (): void {
            $fixture = taskFixture();
            $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

            $root = TaskComment::factory()->create([
                'task_id' => $task->id,
                'user_id' => $fixture['user']->id,
            ]);
            TaskComment::factory()->reply($root)->create([
                'user_id' => $fixture['user']->id,
            ]);
            TaskComment::factory()->create([
                'task_id' => $task->id,
                'user_id' => $fixture['user']->id,
            ]);

            $rowsById = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all())
                ->keyBy('public_id');

            expect($rowsById->get($task->public_id)->comments_count)->toBe(3);
        });

        it('excludes soft-deleted comments from comments_count', function (): void {
            $fixture = taskFixture();
            $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

            $kept = TaskComment::factory()->create([
                'task_id' => $task->id,
                'user_id' => $fixture['user']->id,
            ]);
            $deleted = TaskComment::factory()->create([
                'task_id' => $task->id,
                'user_id' => $fixture['user']->id,
            ]);
            $deleted->delete();

            $rowsById = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all())
                ->keyBy('public_id');

            expect($rowsById->get($task->public_id)->comments_count)->toBe(1);
            expect($kept->fresh()->deleted_at)->toBeNull();
        });

        it('returns comments_count 0 when the task has no comments', function (): void {
            $fixture = taskFixture();
            $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

            $rowsById = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer())->all())
                ->keyBy('public_id');

            expect($rowsById->get($task->public_id)->comments_count)->toBe(0);
        });
    });
});

describe('EnsureContainerNotDoneTaskLimit helper', function (): void {
    it('blocks creating the 101st not-done board task in a container', function (): void {
        $fixture = taskFixture();

        Task::factory()->count(EnsureContainerNotDoneTaskLimit::MAX_NOT_DONE_TASKS)
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create();

        $data = createTaskData($fixture['container'], [
            'title' => 'Over the limit',
        ]);

        expect(fn () => app(CreateTask::class)->handle($fixture['user'], $data))
            ->toThrow(ValidationException::class);
    });

    it('allows creating a task directly in done status when the not-done limit is reached', function (): void {
        $fixture = taskFixture();

        Task::factory()->count(EnsureContainerNotDoneTaskLimit::MAX_NOT_DONE_TASKS)
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create();

        $data = createTaskData($fixture['container'], [
            'title' => 'Done task '.uniqid(),
            'status_key' => $fixture['done']->key,
        ]);

        $result = app(CreateTask::class)->handle($fixture['user'], $data);

        expect($result->status->key)->toBe($fixture['done']->key);
    });
});

describe('ListContainerTasks saved view filters', function (): void {
    it('returns every task when the filter is empty', function (): void {
        $fixture = taskFixture();
        Task::factory()->asBug()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->asTask()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $rows = app(ListContainerTasks::class)->handle(
            $fixture['container'],
            boardViewer(),
            false,
            true,
            ContainerTaskFilterData::from([]),
        );

        expect($rows->count())->toBe(2);
    });

    it('filters by task type', function (): void {
        $fixture = taskFixture();
        $bug = Task::factory()->asBug()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->asTask()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $rows = collect(app(ListContainerTasks::class)->handle(
            $fixture['container'],
            boardViewer(),
            false,
            true,
            ContainerTaskFilterData::from(['types' => ['bug']]),
        )->all());

        expect($rows)->toHaveCount(1);
        expect($rows->first()->public_id)->toBe($bug->public_id);
    });

    it('filters by team', function (): void {
        $fixture = taskFixture();
        $team = Team::factory()->create(['stack_id' => $fixture['stack']->id]);
        $matched = Task::factory()->asTask()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'team_id' => $team->id,
        ]);
        Task::factory()->asTask()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $rows = collect(app(ListContainerTasks::class)->handle(
            $fixture['container'],
            boardViewer(),
            false,
            true,
            ContainerTaskFilterData::from(['team_keys' => [$team->key]]),
        )->all());

        expect($rows)->toHaveCount(1);
        expect($rows->first()->public_id)->toBe($matched->public_id);
    });

    it('filters by priority', function (): void {
        $fixture = taskFixture();
        $urgent = Task::factory()->asTask()->withPriority(TaskPriority::Urgent)->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->asTask()->withPriority(TaskPriority::Low)->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $rows = collect(app(ListContainerTasks::class)->handle(
            $fixture['container'],
            boardViewer(),
            false,
            true,
            ContainerTaskFilterData::from(['priorities' => ['urgent']]),
        )->all());

        expect($rows)->toHaveCount(1);
        expect($rows->first()->public_id)->toBe($urgent->public_id);
    });

    it('filters by assignee', function (): void {
        $fixture = taskFixture();
        $assigned = Task::factory()->asTask()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $assigned->assignees()->attach($fixture['user']->id);
        Task::factory()->asTask()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $rows = collect(app(ListContainerTasks::class)->handle(
            $fixture['container'],
            boardViewer(),
            false,
            true,
            ContainerTaskFilterData::from(['assignee_emails' => [$fixture['user']->email]]),
        )->all());

        expect($rows)->toHaveCount(1);
        expect($rows->first()->public_id)->toBe($assigned->public_id);
    });

    it('combines every filter', function (): void {
        $fixture = taskFixture();
        $team = Team::factory()->create(['stack_id' => $fixture['stack']->id]);
        $matched = Task::factory()->asBug()->withPriority(TaskPriority::High)->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'team_id' => $team->id,
        ]);
        $matched->assignees()->attach($fixture['user']->id);
        Task::factory()->asBug()->withPriority(TaskPriority::High)->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'team_id' => $team->id,
        ]);

        $rows = collect(app(ListContainerTasks::class)->handle(
            $fixture['container'],
            boardViewer(),
            false,
            true,
            ContainerTaskFilterData::from([
                'types' => ['bug'],
                'team_keys' => [$team->key],
                'priorities' => ['high'],
                'assignee_emails' => [$fixture['user']->email],
            ]),
        )->all());

        expect($rows)->toHaveCount(1);
        expect($rows->first()->public_id)->toBe($matched->public_id);
    });

    it('filters tasks placed in the container as a secondary container', function (): void {
        $stack = Stack::factory()->create();
        $home = secondaryTaskContainerFixture($stack);
        $viewed = secondaryTaskContainerFixture($stack);
        $bug = Task::factory()->asBug()->for($home['container'])->for($home['open'], 'status')->create();
        $task = Task::factory()->asTask()->for($home['container'])->for($home['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($bug)->for($viewed['container'])->for($viewed['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($viewed['container'])->for($viewed['open'], 'status')->create();

        $rows = collect(app(ListContainerTasks::class)->handle(
            $viewed['container'],
            boardViewer(),
            false,
            true,
            ContainerTaskFilterData::from(['types' => ['bug']]),
        )->all());

        expect($rows)->toHaveCount(1);
        expect($rows->first()->public_id)->toBe($bug->public_id);
        expect($rows->first()->is_main_container)->toBeFalse();
    });
});

describe('ListContainerTasks hidden containers', function (): void {
    it('never names a container the viewer cannot see', function (): void {
        $fixture = hiddenMainContainerFixture();

        $row = collect(app(ListContainerTasks::class)->handle($fixture['visible'], $fixture['member'], false, true)->all())
            ->firstWhere('public_id', $fixture['task']->public_id);

        expect($row->main_container->is_hidden)->toBeTrue();
        expect($row->main_container->name)->toBe(ContainerSummaryData::HIDDEN_NAME);
        expect(collect($row->secondary_placements->all())->map(fn ($placement): string => $placement->container->public_id)->all())
            ->toBe([$fixture['visible']->public_id]);
        expect(json_encode($row->toArray()))
            ->not->toContain($fixture['hidden']->name)
            ->not->toContain($fixture['otherHidden']->name);
    });

    it('names every container for a viewer who can see them all', function (): void {
        $fixture = hiddenMainContainerFixture();

        $row = collect(app(ListContainerTasks::class)->handle($fixture['visible'], $fixture['admin'], false, true)->all())
            ->firstWhere('public_id', $fixture['task']->public_id);

        expect($row->main_container->name)->toBe($fixture['hidden']->name);
        expect($row->main_container->is_hidden)->toBeFalse();
        expect($row->secondary_placements)->toHaveCount(2);
    });
});

describe('ListContainerTasks without done tasks', function (): void {
    it('leaves out done rows from main tasks, subtasks and placements', function (): void {
        $stack = Stack::factory()->create();
        $board = secondaryTaskContainerFixture($stack);
        $home = secondaryTaskContainerFixture($stack);
        $openTask = Task::factory()->for($board['container'])->for($board['open'], 'status')->create();
        $doneTask = Task::factory()->for($board['container'])->for($board['done'], 'status')->create();
        $doneSubtask = Task::factory()->for($board['container'])->for($board['done'], 'status')->create(['parent_task_id' => $openTask->id]);
        $placedDone = Task::factory()->for($home['container'])->for($home['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($placedDone)->for($board['container'])->for($board['done'], 'status')->create();
        $placedOpen = Task::factory()->for($home['container'])->for($home['done'], 'status')->create();
        TaskContainerPlacement::factory()->for($placedOpen)->for($board['container'])->for($board['open'], 'status')->create();

        $rows = collect(app(ListContainerTasks::class)->handle($board['container'], boardViewer(), true, false)->all());

        expect($rows->pluck('public_id')->sort()->values()->all())
            ->toBe(collect([$openTask->public_id, $placedOpen->public_id])->sort()->values()->all());
        expect($rows->pluck('public_id')->all())->not->toContain($doneTask->public_id, $doneSubtask->public_id, $placedDone->public_id);
    });
});
