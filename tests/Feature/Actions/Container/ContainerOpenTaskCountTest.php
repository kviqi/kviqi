<?php

use App\Actions\Container\GetContainer;
use App\Actions\Container\ListContainers;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

/**
 * A container with two open top-level tasks, one done task, an open subtask,
 * a deleted open task, and one task placed in it from elsewhere (open there)
 * plus one placed and done there.
 *
 * @return array{stack: Stack, set: StatusSet, open: Status, done: Status, container: Container, user: User}
 */
function containerWithMixedTasks(): array
{
    $fixture = taskFixture();
    $inContainer = ['container_id' => $fixture['container']->id];

    Task::factory()->count(2)->create([...$inContainer, 'status_id' => $fixture['open']->id]);
    $parent = Task::factory()->create([...$inContainer, 'status_id' => $fixture['done']->id]);
    Task::factory()->create([...$inContainer, 'status_id' => $fixture['open']->id, 'parent_task_id' => $parent->id]);
    Task::factory()->create([...$inContainer, 'status_id' => $fixture['open']->id])->delete();

    $elsewhere = secondaryTaskContainerFixture($fixture['stack']);

    foreach ([$fixture['open'], $fixture['done']] as $placementStatus) {
        $task = Task::factory()->create([
            'container_id' => $elsewhere['container']->id,
            'status_id' => $elsewhere['open']->id,
        ]);
        TaskContainerPlacement::factory()->for($task)->for($fixture['container'])->for($placementStatus, 'status')->create();
    }

    return $fixture;
}

describe('a container\'s active task count', function (): void {
    it('counts top-level tasks and tasks placed here that are not done here', function (): void {
        $fixture = containerWithMixedTasks();

        $container = app(GetContainer::class)->handle($fixture['container']);

        expect($container->open_task_count)->toBe(3)
            ->and($container->task_count)->toBe(4);
    });

    it('gives the same count in the container list', function (): void {
        $fixture = containerWithMixedTasks();

        $listed = app(ListContainers::class)->handle($fixture['user'])
            ->firstWhere('public_id', $fixture['container']->public_id);

        expect($listed->open_task_count)->toBe(3);
    });
});
