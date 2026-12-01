<?php

use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('SyncTaskAssignees action', function (): void {
    it('syncs assignees who are members of the container', function (): void {
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['user']->stack_id]);
        $fixture['container']->users()->attach($member->id);

        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create();

        $data = SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [$member->email],
        ]);

        $result = app(SyncTaskAssignees::class)->handle($task, $data, $fixture['user']);

        expect($result->assignees)->toHaveCount(1);
        expect($result->assignees->first()->name)->toBe($member->name);
        expect($task->fresh()->assignees()->where('users.id', $member->id)->exists())->toBeTrue();
    });

    it('throws when an assignee is not a member of the container', function (): void {
        $fixture = taskFixture();
        $outsider = User::factory()->create(['stack_id' => $fixture['user']->stack_id]);

        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create();

        $data = SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [$outsider->email],
        ]);

        expect(fn () => app(SyncTaskAssignees::class)->handle($task, $data, $fixture['user']))
            ->toThrow(ValidationException::class);
    });

    it('refuses a connected tool as an assignee, even one on the container', function (): void {
        $fixture = taskFixture();
        $tool = User::factory()->integration()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($tool->id);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expectValidationError(fn () => app(SyncTaskAssignees::class)->handle($task, SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [$tool->email],
        ]), $fixture['user']), 'assignee_emails');

        expect($task->fresh()->assignees)->toBeEmpty();
    });

    it('clears all assignees when an empty email list is provided', function (): void {
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['user']->stack_id]);
        $fixture['container']->users()->attach($member->id);

        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create();

        $task->assignees()->attach($member->id);

        $data = SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [],
        ]);

        $result = app(SyncTaskAssignees::class)->handle($task, $data, $fixture['user']);

        expect($result->assignees)->toBeEmpty();
        expect($task->fresh()->assignees)->toBeEmpty();
    });

    it('allows the acting user to assign themselves when they are a container member', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);
        $container->users()->attach($user->id);

        $task = Task::factory()->for($container)->for($open, 'status')->create();

        $data = SyncTaskAssigneesData::from([
            'container_public_id' => $container->public_id,
            'assignee_emails' => [$user->email],
        ]);

        $result = app(SyncTaskAssignees::class)->handle($task, $data, $user);

        expect($result->assignees)->toHaveCount(1);
        expect($result->assignees->first()->name)->toBe($user->name);
    });
});
