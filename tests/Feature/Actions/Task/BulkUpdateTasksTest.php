<?php

use App\Actions\Task\BulkUpdateTasks;
use App\Actions\Task\Data\BulkTasksResultData;
use App\Actions\Task\Data\BulkUpdateTasksData;
use App\Enums\TaskPriority;
use App\Enums\TaskType;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

/**
 * Run one bulk change on the given tasks of a container.
 *
 * @param  list<Task>  $tasks
 * @param  array<string, mixed>  $change
 */
function bulkUpdateTasks(User $actor, Container $container, array $tasks, array $change): BulkTasksResultData
{
    return app(BulkUpdateTasks::class)->handle(BulkUpdateTasksData::from([
        'container_public_id' => $container->public_id,
        'task_public_ids' => array_map(fn (Task $task): string => $task->public_id, $tasks),
        ...$change,
    ]), $actor);
}

describe('BulkUpdateTasks action', function (): void {
    it('changes the main status of tasks here and the placement status of a task placed here secondarily', function (): void {
        $fixture = taskFixture();
        $elsewhere = secondaryTaskContainerFixture($fixture['stack']);
        $first = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $placed = Task::factory()->for($elsewhere['container'])->for($elsewhere['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($placed)->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $result = bulkUpdateTasks($fixture['user'], $fixture['container'], [$first, $second, $placed], [
            'change' => 'status',
            'status_key' => $fixture['done']->key,
        ]);

        expect($result->changed)->toBe(3)
            ->and($first->fresh()->status_id)->toBe($fixture['done']->id)
            ->and($second->fresh()->status_id)->toBe($fixture['done']->id)
            ->and($placed->fresh()->status_id)->toBe($elsewhere['open']->id)
            ->and(TaskContainerPlacement::query()->where('task_id', $placed->id)->value('status_id'))->toBe($fixture['done']->id);
    });

    it('sets a field on every selected task', function (array $change, string $attribute, mixed $expected): void {
        $fixture = taskFixture();
        $tasks = Task::factory()->count(2)->for($fixture['container'])->for($fixture['open'], 'status')->create(['type' => TaskType::Task]);

        $result = bulkUpdateTasks($fixture['user'], $fixture['container'], $tasks->all(), $change);

        expect($result->changed)->toBe(2);
        $tasks->each(fn (Task $task) => expect($task->fresh()->{$attribute})->toEqual($expected));
    })->with([
        'type' => [['change' => 'type', 'type' => 'bug'], 'type', TaskType::Bug],
        'priority' => [['change' => 'priority', 'priority' => 'high'], 'priority', TaskPriority::High],
        'points' => [['change' => 'points', 'points' => 5], 'sprint_points', 5],
    ]);

    it('sets and clears the due date', function (): void {
        $fixture = taskFixture();
        $tasks = Task::factory()->count(2)->for($fixture['container'])->for($fixture['open'], 'status')->create();

        bulkUpdateTasks($fixture['user'], $fixture['container'], $tasks->all(), ['change' => 'due_date', 'due_date' => '2027-01-15']);
        $tasks->each(fn (Task $task) => expect($task->fresh()->due_date->toDateString())->toBe('2027-01-15'));

        bulkUpdateTasks($fixture['user'], $fixture['container'], $tasks->all(), ['change' => 'due_date', 'due_date' => null]);
        $tasks->each(fn (Task $task) => expect($task->fresh()->due_date)->toBeNull());
    });

    it('adds and removes assignees, keeping the others, and counts only tasks that changed', function (): void {
        $fixture = taskFixture();
        [$kept, $removed, $added] = User::factory()->count(3)->create(['stack_id' => $fixture['stack']->id])->all();
        $fixture['container']->users()->attach([$kept->id, $removed->id, $added->id]);
        $first = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $alreadyDone = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $first->assignees()->attach([$kept->id, $removed->id]);
        $alreadyDone->assignees()->attach($added->id);

        $result = bulkUpdateTasks($fixture['user'], $fixture['container'], [$first, $second, $alreadyDone], [
            'change' => 'assignees',
            'add_assignee_emails' => [$added->email],
            'remove_assignee_emails' => [$removed->email],
        ]);

        expect($result->changed)->toBe(2)
            ->and($first->fresh()->assignees()->pluck('users.id')->sort()->values()->all())->toBe(collect([$kept->id, $added->id])->sort()->values()->all())
            ->and($second->fresh()->assignees()->pluck('users.id')->all())->toBe([$added->id])
            ->and($alreadyDone->fresh()->assignees()->pluck('users.id')->all())->toBe([$added->id]);
    });

    it('adds and removes this container\'s tags, leaving other containers\' tags alone', function (): void {
        $fixture = taskFixture();
        $elsewhere = secondaryTaskContainerFixture($fixture['stack']);
        $removedTag = Tag::factory()->for($fixture['container'])->create();
        $addedTag = Tag::factory()->for($fixture['container'])->create();
        $otherTag = Tag::factory()->for($elsewhere['container'])->create();
        $first = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $first->tags()->attach([$removedTag->id, $otherTag->id]);

        $result = bulkUpdateTasks($fixture['user'], $fixture['container'], [$first, $second], [
            'change' => 'tags',
            'add_tag_public_ids' => [$addedTag->public_id],
            'remove_tag_public_ids' => [$removedTag->public_id],
        ]);

        expect($result->changed)->toBe(2)
            ->and($first->fresh()->tags()->pluck('tags.id')->sort()->values()->all())->toBe(collect([$addedTag->id, $otherTag->id])->sort()->values()->all())
            ->and($second->fresh()->tags()->pluck('tags.id')->all())->toBe([$addedTag->id]);
    });

    it('moves tasks here, with a selected subtask going along with its parent, and moves a secondary placement', function (): void {
        $stack = Stack::factory()->create();
        $actor = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $elsewhere = secondaryTaskContainerFixture($stack);
        $parent = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $subtask = Task::factory()->for($source['container'])->for($source['open'], 'status')->create(['parent_task_id' => $parent->id]);
        $placed = Task::factory()->for($elsewhere['container'])->for($elsewhere['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($placed)->for($source['container'])->for($source['open'], 'status')->create();

        $result = bulkUpdateTasks($actor, $source['container'], [$subtask, $parent, $placed], [
            'change' => 'move',
            'target_container_public_id' => $target['container']->public_id,
        ]);

        expect($result->changed)->toBe(3)
            ->and($parent->fresh()->container_id)->toBe($target['container']->id)
            ->and($subtask->fresh()->container_id)->toBe($target['container']->id)
            ->and($placed->fresh()->container_id)->toBe($elsewhere['container']->id)
            ->and($placed->fresh()->isPlacedIn($source['container']->id))->toBeFalse()
            ->and($placed->fresh()->isPlacedIn($target['container']->id))->toBeTrue();
    });

    it('adds tasks to another container, skipping a task already there', function (): void {
        $fixture = taskFixture();
        $target = secondaryTaskContainerFixture($fixture['stack']);
        $first = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $alreadyThere = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($alreadyThere)->for($target['container'])->for($target['done'], 'status')->create();

        $result = bulkUpdateTasks($fixture['user'], $fixture['container'], [$first, $alreadyThere], [
            'change' => 'add_to_container',
            'target_container_public_id' => $target['container']->public_id,
        ]);

        expect($result->changed)->toBe(1)
            ->and($first->fresh()->container_id)->toBe($fixture['container']->id)
            ->and(TaskContainerPlacement::query()->where('task_id', $first->id)->where('container_id', $target['container']->id)->value('status_id'))->toBe($target['open']->id)
            ->and(TaskContainerPlacement::query()->where('task_id', $alreadyThere->id)->where('container_id', $target['container']->id)->value('status_id'))->toBe($target['done']->id);
    });
});

describe('BulkUpdateTasks refusals', function (): void {
    it('changes nothing when one task is not in the container', function (): void {
        $fixture = taskFixture();
        $elsewhere = secondaryTaskContainerFixture($fixture['stack']);
        $here = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $notHere = Task::factory()->for($elsewhere['container'])->for($elsewhere['open'], 'status')->create();

        expectValidationError(fn () => bulkUpdateTasks($fixture['user'], $fixture['container'], [$here, $notHere], [
            'change' => 'priority',
            'priority' => 'urgent',
        ]), 'task_public_ids');

        expect($here->fresh()->priority)->toBeNull()
            ->and($notHere->fresh()->priority)->toBeNull();
    });

    it('rolls back every task when one fails part way', function (): void {
        $stack = Stack::factory()->create();
        $actor = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $parent = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $loneSubtask = Task::factory()->for($source['container'])->for($source['open'], 'status')->create(['parent_task_id' => Task::factory()->for($source['container'])->for($source['open'], 'status')->create()->id]);

        expectValidationError(fn () => bulkUpdateTasks($actor, $source['container'], [$parent, $loneSubtask], [
            'change' => 'move',
            'target_container_public_id' => $target['container']->public_id,
        ]), 'container_public_id');

        expect($parent->fresh()->container_id)->toBe($source['container']->id)
            ->and($loneSubtask->fresh()->container_id)->toBe($source['container']->id);
    });

    it('refuses a target container the person cannot see', function (): void {
        $fixture = taskFixture();
        $foreign = secondaryTaskContainerFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expectValidationError(fn () => bulkUpdateTasks($fixture['user'], $fixture['container'], [$task], [
            'change' => 'move',
            'target_container_public_id' => $foreign['container']->public_id,
        ]), 'target_container_public_id');

        expect($task->fresh()->container_id)->toBe($fixture['container']->id);
    });

    it('requires the field its change needs', function (array $change, string $key): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expectValidationError(fn () => BulkUpdateTasksData::validate([
            'container_public_id' => $fixture['container']->public_id,
            'task_public_ids' => [$task->public_id],
            ...$change,
        ]), $key);
    })->with([
        'status' => [['change' => 'status'], 'status_key'],
        'due date' => [['change' => 'due_date'], 'due_date'],
        'move' => [['change' => 'move'], 'target_container_public_id'],
        'no tasks' => [['change' => 'type', 'type' => 'bug', 'task_public_ids' => []], 'task_public_ids'],
    ]);
});
