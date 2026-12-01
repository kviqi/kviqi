<?php

use App\Actions\Task\ListSubtasks;
use App\Models\Task;

describe('ListSubtasks action', function (): void {
    it('returns direct children ordered by sort_order then id', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 1,
            'title' => 'Second',
        ]);
        $first = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 0,
            'title' => 'First',
        ]);
        $otherParent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $otherParent->id,
        ]);

        $results = app(ListSubtasks::class)->handle($parent);

        expect($results)->toHaveCount(2);
        expect($results->first()->public_id)->toBe($first->public_id);
        expect($results->last()->public_id)->toBe($second->public_id);
        expect($results->every(fn ($row) => $row->is_subtask))->toBeTrue();
    });

    it('returns an empty collection when the parent has no subtasks', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expect(app(ListSubtasks::class)->handle($parent))->toBeEmpty();
    });
});
