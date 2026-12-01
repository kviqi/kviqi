<?php

use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;
use App\Policies\ContainerPolicy;
use Illuminate\Support\Facades\Gate;

describe('stack authorization gates and policies', function (): void {
    it('allows stack admins to manage teams, status sets, and stack users', function (): void {
        $admin = User::factory()->stackAdmin()->create();

        expect(Gate::forUser($admin)->allows('manage-teams'))->toBeTrue();
        expect(Gate::forUser($admin)->allows('manage-status-sets'))->toBeTrue();
        expect(Gate::forUser($admin)->allows('manage-stack-users'))->toBeTrue();
    });

    it('allows stack members to manage teams and status sets but not stack users', function (): void {
        $member = User::factory()->create();

        expect(Gate::forUser($member)->allows('manage-teams'))->toBeTrue();
        expect(Gate::forUser($member)->allows('manage-status-sets'))->toBeTrue();
        expect(Gate::forUser($member)->allows('manage-stack-users'))->toBeFalse();
    });

    it('allows stack members to create and update containers in their stack', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $member = User::factory()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $container = Container::factory()->create(['stack_id' => $stack->id, 'status_set_id' => $set->id]);
        $policy = new ContainerPolicy;

        expect($policy->create($admin))->toBeTrue();
        expect($policy->create($member))->toBeTrue();
        expect($policy->update($admin, $container))->toBeTrue();
        expect($policy->update($member, $container))->toBeTrue();
        expect($policy->delete($admin, $container))->toBeTrue();
        expect($policy->delete($member, $container))->toBeTrue();
        expect($policy->syncUsers($admin, $container))->toBeTrue();
        expect($policy->syncUsers($member, $container))->toBeTrue();
    });

    it('denies stack members from container operations in another stack', function (): void {
        $fixture = stackFixture();
        $otherStack = Stack::factory()->create();
        $otherSet = StatusSet::factory()->create(['stack_id' => $otherStack->id]);
        $otherContainer = Container::factory()->create([
            'stack_id' => $otherStack->id,
            'status_set_id' => $otherSet->id,
        ]);
        $policy = new ContainerPolicy;

        expect($policy->update($fixture['member'], $otherContainer))->toBeFalse();
        expect($policy->delete($fixture['member'], $otherContainer))->toBeFalse();
        expect($policy->syncUsers($fixture['member'], $otherContainer))->toBeFalse();
    });

    it('allows platform admins to bypass stack gates', function (): void {
        $platformAdmin = User::factory()->admin()->create();

        expect(Gate::forUser($platformAdmin)->allows('manage-teams'))->toBeTrue();
        expect(Gate::forUser($platformAdmin)->allows('manage-stack-users'))->toBeTrue();
    });
});
