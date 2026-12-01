<?php

use App\Actions\Task\Data\UpdateTaskData;
use App\Actions\Task\UpdateTask;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('UpdateTask action', function (): void {
    it('updates task fields and returns TaskData', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $user = taskActorForStack($fixture['container']->stack);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $result = app(UpdateTask::class)->handle($task, updateTaskData($task, [
            'type' => 'bug',
            'title' => 'Updated Title '.uniqid(),
            'description' => 'Some description',
            'priority' => 'high',
        ]), $user);

        expect($result->title)->toContain('Updated Title');
        expect($result->description)->toBe('Some description');
    });

    it('changes status when an explicit status_key within the set is provided', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $user = taskActorForStack($fixture['container']->stack);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $result = app(UpdateTask::class)->handle($task, updateTaskData($task, ['status_key' => $fixture['done']->key]), $user);

        expect($result->status->key)->toBe($fixture['done']->key);
    });

    it('throws ValidationException when the provided status is outside the container set', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $foreign = secondaryTaskContainerFixture();
        $user = taskActorForStack($fixture['container']->stack);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expect(fn () => app(UpdateTask::class)->handle($task, updateTaskData($task, ['status_key' => $foreign['open']->key]), $user))
            ->toThrow(ValidationException::class);
    });

    it('remaps status preserving type when moving containers', function (StatusType $type, string $sourceFactory, string $targetFactory): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $setA = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $sourceStatus = Status::factory()->for($setA)->{$sourceFactory}()->create(['sort_order' => 0]);
        if ($sourceFactory !== 'open') {
            Status::factory()->for($setA)->open()->create(['sort_order' => 1]);
        }
        Status::factory()->for($setA)->done()->create(['sort_order' => 2]);
        $containerA = Container::factory()->for($setA)->create(['stack_id' => $stack->id]);

        $setB = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $targetStatus = Status::factory()->for($setB)->{$targetFactory}()->create(['sort_order' => 0]);
        if ($targetFactory !== 'open') {
            Status::factory()->for($setB)->open()->create(['sort_order' => 1]);
        }
        Status::factory()->for($setB)->done()->create(['sort_order' => 2]);
        $containerB = Container::factory()->for($setB)->create(['stack_id' => $stack->id]);

        $task = Task::factory()->for($containerA)->for($sourceStatus, 'status')->create();
        $result = app(UpdateTask::class)->handle($task, updateTaskData($task, ['container_public_id' => $containerB->public_id]), $user);

        expect($result->status->key)->toBe($targetStatus->key);
        expect($result->status->type)->toBe($type);
    })->with([
        'open to open' => [StatusType::Open, 'open', 'open'],
        'done to done' => [StatusType::Done, 'done', 'done'],
        'active to active' => [StatusType::Active, 'active', 'active'],
    ]);

    it('remaps active to open when the target set has no active status', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $setA = StatusSet::factory()->create(['stack_id' => $stack->id]);
        Status::factory()->for($setA)->open()->create(['sort_order' => 0]);
        $active = Status::factory()->for($setA)->active()->create(['sort_order' => 1]);
        $containerA = Container::factory()->for($setA)->create(['stack_id' => $stack->id]);

        $setB = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $openB = Status::factory()->for($setB)->open()->create(['sort_order' => 0]);
        Status::factory()->for($setB)->done()->create(['sort_order' => 1]);
        $containerB = Container::factory()->for($setB)->create(['stack_id' => $stack->id]);

        $task = Task::factory()->for($containerA)->for($active, 'status')->create();
        $result = app(UpdateTask::class)->handle($task, updateTaskData($task, ['container_public_id' => $containerB->public_id]), $user);

        expect($result->status->key)->toBe($openB->key);
        expect($result->status->type)->toBe(StatusType::Open);
    });

    it('appends to the end of the target group after a container move', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        Task::factory()->for($target['container'])->for($target['open'], 'status')->create(['sort_order' => 0]);
        Task::factory()->for($target['container'])->for($target['open'], 'status')->create(['sort_order' => 1]);
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();

        $result = app(UpdateTask::class)->handle($task, updateTaskData($task, ['container_public_id' => $target['container']->public_id]), $user);

        expect($result->sort_order)->toBe(2);
    });

    it('preserves sort_order on title-only updates', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $user = taskActorForStack($fixture['container']->stack);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 7]);

        $result = app(UpdateTask::class)->handle($task, updateTaskData($task, ['title' => 'Title-only change '.uniqid()]), $user);

        expect($result->sort_order)->toBe(7);
    });

    it('logs status and container changes', function (): void {
        $stack = Stack::factory()->create();
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        test()->actingAs($user);

        app(UpdateTask::class)->handle($task, updateTaskData($task, [
            'container_public_id' => $target['container']->public_id,
            'status_key' => $target['done']->key,
        ]), $user);

        expect($task->activityLogs()->where('event', 'container_moved')->exists())->toBeTrue();
        expect($task->activityLogs()->where('event', 'status_changed')->exists())->toBeTrue();
    });

    it('preserves other secondary placements when moving the main container', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $other = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $placement = TaskContainerPlacement::factory()->for($task)->for($other['container'])->for($other['open'], 'status')->create();

        app(UpdateTask::class)->handle($task, updateTaskData($task, ['container_public_id' => $target['container']->public_id]), $user);

        expect($task->fresh()->container_id)->toBe($target['container']->id);
        expect(TaskContainerPlacement::find($placement->id))->not->toBeNull();
    });

    it('removes a conflicting secondary placement when moving to that main container', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $placement = TaskContainerPlacement::factory()->for($task)->for($target['container'])->for($target['open'], 'status')->create();

        app(UpdateTask::class)->handle($task, updateTaskData($task, ['container_public_id' => $target['container']->public_id]), $user);

        expect(TaskContainerPlacement::find($placement->id))->toBeNull();
        expect(TaskContainerPlacement::withTrashed()->find($placement->id)->deleted_at)->not->toBeNull();
    });

    it('cascades container moves to all subtasks when moving a parent task', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $parent = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $subtask = Task::factory()->for($source['container'])->for($source['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        app(UpdateTask::class)->handle(
            $parent,
            updateTaskData($parent, ['container_public_id' => $target['container']->public_id]),
            $user,
        );

        expect($parent->fresh()->container_id)->toBe($target['container']->id);
        expect($subtask->fresh()->container_id)->toBe($target['container']->id);
        expect($subtask->fresh()->status_id)->toBe($target['open']->id);
    });
    it('keeps a subtask in its place under the parent when its status changes', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $user = taskActorForStack($fixture['container']->stack);
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 9]);
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 2,
        ]);

        app(UpdateTask::class)->handle($subtask, updateTaskData($subtask, ['status_key' => $fixture['done']->key]), $user);

        expect($subtask->fresh()->status_id)->toBe($fixture['done']->id);
        expect($subtask->fresh()->sort_order)->toBe(2);
    });
});

describe('UpdateTask partial payloads', function (): void {
    it('changes only the title when only the title is sent', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $user = taskActorForStack($fixture['container']->stack);
        $team = Team::factory()->create(['stack_id' => $fixture['container']->stack_id]);
        $assignee = User::factory()->create(['stack_id' => $fixture['container']->stack_id]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create([
            'team_id' => $team->id,
            'description' => 'Keep me',
            'priority' => 'high',
            'sort_order' => 6,
        ]);
        $task->assignees()->attach($assignee->id);
        $task->stakeholders()->attach($user->id);

        app(UpdateTask::class)->handle($task, UpdateTaskData::from(['title' => 'Only the title']), $user);

        $fresh = $task->fresh();
        expect($fresh->title)->toBe('Only the title');
        expect($fresh->container_id)->toBe($fixture['container']->id);
        expect($fresh->status_id)->toBe($fixture['done']->id);
        expect($fresh->team_id)->toBe($team->id);
        expect($fresh->description)->toBe('Keep me');
        expect($fresh->priority?->value)->toBe('high');
        expect($fresh->sort_order)->toBe(6);
        expect($fresh->assignees()->pluck('users.id')->all())->toBe([$assignee->id]);
        expect($fresh->stakeholders()->pluck('users.id')->all())->toBe([$user->id]);
    });

    it('does not move a task saved with its own main container from a secondary placement view', function (): void {
        $fixture = hiddenMainContainerFixture();
        $task = $fixture['task'];
        $sortOrder = $task->fresh()->sort_order;

        foreach ([$fixture['admin'], $fixture['member']] as $user) {
            app(UpdateTask::class)->handle($task->fresh(), UpdateTaskData::from([
                'container_public_id' => $fixture['hidden']->public_id,
                'title' => 'Saved from the shared board',
            ]), $user);

            $fresh = $task->fresh();
            expect($fresh->container_id)->toBe($fixture['hidden']->id);
            expect($fresh->status_id)->toBe($fixture['open']->id);
            expect($fresh->sort_order)->toBe($sortOrder);
            expect($fresh->title)->toBe('Saved from the shared board');
            expect(TaskContainerPlacement::where('task_id', $task->id)->pluck('container_id')->sort()->values()->all())
                ->toBe(collect([$fixture['visible']->id, $fixture['otherHidden']->id])->sort()->values()->all());
        }
    });

    it('keeps a hidden main container when a member saves without sending a container', function (): void {
        $fixture = hiddenMainContainerFixture();

        $result = app(UpdateTask::class)->handle($fixture['task'], UpdateTaskData::from(['title' => 'Renamed by member']), $fixture['member']);

        expect($fixture['task']->fresh()->container_id)->toBe($fixture['hidden']->id);
        expect($result->main_container->is_hidden)->toBeTrue();
        expect($result->main_container->public_id)->toBe($fixture['hidden']->public_id);
    });
});
