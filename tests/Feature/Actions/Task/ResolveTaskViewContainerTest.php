<?php

use App\Actions\Task\Helpers\ResolveTaskViewContainer;
use App\Enums\ContainerVisibility;
use App\Models\Stack;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

describe('ResolveTaskViewContainer action', function (): void {
    it('returns the main container when the user can see it', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $main['container']->update(['visibility' => ContainerVisibility::Stack]);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $member = User::factory()->create(['stack_id' => $stack->id]);

        $result = app(ResolveTaskViewContainer::class)->handle($task, $member);

        expect($result->id)->toBe($main['container']->id);
    });

    it('falls back to a visible secondary container when the main container is hidden', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $secondary = secondaryTaskContainerFixture($stack);
        $main['container']->update(['visibility' => ContainerVisibility::Invited]);
        $secondary['container']->update(['visibility' => ContainerVisibility::Stack]);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $member = User::factory()->create(['stack_id' => $stack->id]);

        $result = app(ResolveTaskViewContainer::class)->handle($task, $member);

        expect($result->id)->toBe($secondary['container']->id);
    });

    it('throws when the user can see none of the task containers', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $main['container']->update(['visibility' => ContainerVisibility::Invited]);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $member = User::factory()->create(['stack_id' => $stack->id]);

        expect(fn () => app(ResolveTaskViewContainer::class)->handle($task, $member))
            ->toThrow(ModelNotFoundException::class);
    });
});
