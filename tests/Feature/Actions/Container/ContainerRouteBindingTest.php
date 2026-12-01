<?php

use App\Enums\ContainerVisibility;
use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;
use App\Policies\ContainerPolicy;

describe('Container route binding and visibility', function (): void {
    it('returns null when the container belongs to another stack', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $set = StatusSet::factory()->create(['stack_id' => $stackB->id]);
        $container = Container::factory()->create([
            'stack_id' => $stackB->id,
            'status_set_id' => $set->id,
        ]);
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);

        $this->actingAs($user);

        expect((new Container)->resolveRouteBinding($container->public_id))->toBeNull();
    });

    it('returns null for a member who is not assigned to the container', function (): void {
        $fixture = stackFixture();
        $member = $fixture['member'];

        $this->actingAs($member);

        expect((new Container)->resolveRouteBinding($fixture['container']->public_id))->toBeNull();
    });

    it('resolves the container for a stack admin without membership', function (): void {
        $fixture = stackFixture();

        $this->actingAs($fixture['admin']);

        $resolved = (new Container)->resolveRouteBinding($fixture['container']->public_id);

        expect($resolved)->not->toBeNull();
        expect($resolved->id)->toBe($fixture['container']->id);
    });

    it('resolves the container for a member with membership', function (): void {
        $fixture = stackFixture();
        $fixture['container']->users()->attach($fixture['member']);

        $this->actingAs($fixture['member']);

        $resolved = (new Container)->resolveRouteBinding($fixture['container']->public_id);

        expect($resolved)->not->toBeNull();
        expect($resolved->id)->toBe($fixture['container']->id);
    });

    it('resolves a stack-visible container for a member without an invite', function (): void {
        $fixture = stackFixture();
        $fixture['container']->update(['visibility' => ContainerVisibility::Stack]);

        $this->actingAs($fixture['member']);

        $resolved = (new Container)->resolveRouteBinding($fixture['container']->public_id);

        expect($resolved)->not->toBeNull();
        expect($resolved->id)->toBe($fixture['container']->id);
    });

    it('denies view policy for a same-stack member without membership', function (): void {
        $fixture = stackFixture();
        $policy = new ContainerPolicy;

        expect($policy->view($fixture['member'], $fixture['container']))->toBeFalse();
        expect($policy->view($fixture['admin'], $fixture['container']))->toBeTrue();
    });
});
