<?php

use App\Actions\Container\Data\SyncContainerUsersData;
use App\Actions\Container\SyncContainerUsers;
use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('SyncContainerUsers action', function (): void {
    it('assigns users from the same stack to a container', function (): void {
        $stack = Stack::factory()->create();
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $container = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);
        $actor = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $users = User::factory()->count(2)->create(['stack_id' => $stack->id]);

        $data = SyncContainerUsersData::from([
            'user_emails' => $users->pluck('email')->toArray(),
        ]);

        $result = app(SyncContainerUsers::class)->handle($container, $data, $actor);

        expect($result->users->toCollection()->pluck('email')->toArray())
            ->toEqualCanonicalizing($users->pluck('email')->toArray());
    });

    it('rejects users from another stack', function (): void {
        $stack = Stack::factory()->create();
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $container = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);
        $actor = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $sameStackUser = User::factory()->create(['stack_id' => $stack->id]);
        $otherStackUser = User::factory()->create();

        $data = SyncContainerUsersData::from([
            'user_emails' => [$sameStackUser->email, $otherStackUser->email],
        ]);

        expect(fn () => app(SyncContainerUsers::class)->handle($container, $data, $actor))
            ->toThrow(ValidationException::class);
    });

    it('removes users that are not in the new list (sync)', function (): void {
        $stack = Stack::factory()->create();
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $container = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);
        $actor = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $userA = User::factory()->create(['stack_id' => $stack->id]);
        $userB = User::factory()->create(['stack_id' => $stack->id]);
        $container->users()->attach([$userA->id, $userB->id]);

        $data = SyncContainerUsersData::from([
            'user_emails' => [$userA->email],
        ]);

        $result = app(SyncContainerUsers::class)->handle($container, $data, $actor);

        $emails = $result->users->toCollection()->pluck('email')->toArray();
        expect($emails)->toContain($userA->email);
        expect($emails)->not->toContain($userB->email);
    });

    it('clears all users when user_emails is empty', function (): void {
        $stack = Stack::factory()->create();
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $container = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);
        $actor = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $user = User::factory()->create(['stack_id' => $stack->id]);
        $container->users()->attach($user->id);

        $data = SyncContainerUsersData::from(['user_emails' => []]);

        $result = app(SyncContainerUsers::class)->handle($container, $data, $actor);

        expect($result->users->toCollection())->toHaveCount(0);
    });
});
