<?php

use App\Models\Task;
use App\Models\User;

describe('Task route binding', function (): void {
    it('returns null when the task belongs to another stack', function (): void {
        $fixture = taskFixture();
        $otherFixture = taskFixture();
        $otherTask = Task::factory()
            ->for($otherFixture['container'])
            ->for($otherFixture['open'], 'status')
            ->create();
        $otherTask->load('container');

        $this->actingAs($fixture['user']);

        expect((new Task)->resolveRouteBinding($otherTask->public_id))->toBeNull();
    });

    it('resolves a task by public id for a stack admin', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create();

        $this->actingAs($fixture['user']);

        $resolved = (new Task)->resolveRouteBinding($task->public_id);

        expect($resolved?->id)->toBe($task->id);
    });

    it('returns null for a non-member on the task main container', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create();
        $outsider = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        $this->actingAs($outsider);

        expect((new Task)->resolveRouteBinding($task->public_id))->toBeNull();
    });
});
