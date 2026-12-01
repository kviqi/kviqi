<?php

use App\Models\SprintSeries;
use App\Models\Stack;
use App\Models\User;
use App\Policies\SprintSeriesPolicy;
use Illuminate\Support\Facades\Gate;

describe('SprintSeriesPolicy', function (): void {
    it('allows stack members to manage sprint series in their stack', function (): void {
        $stack = Stack::factory()->create();
        $member = User::factory()->create(['stack_id' => $stack->id]);
        $series = SprintSeries::factory()->create(['stack_id' => $stack->id]);
        $policy = new SprintSeriesPolicy;

        expect($policy->viewAny($member))->toBeTrue();
        expect($policy->create($member))->toBeTrue();
        expect($policy->view($member, $series))->toBeTrue();
        expect($policy->update($member, $series))->toBeTrue();
        expect($policy->delete($member, $series))->toBeTrue();
        expect($policy->createNextSprint($member, $series))->toBeTrue();
        expect($policy->carryOver($member))->toBeTrue();
    });

    it('denies stack members access to series in another stack', function (): void {
        $series = SprintSeries::factory()->create();
        $member = User::factory()->create();
        $policy = new SprintSeriesPolicy;

        expect($policy->view($member, $series))->toBeFalse();
        expect($policy->update($member, $series))->toBeFalse();
    });

    it('allows platform admins to bypass stack gates', function (): void {
        $platformAdmin = User::factory()->admin()->create();

        expect(Gate::forUser($platformAdmin)->allows('viewAny', SprintSeries::class))->toBeTrue();
    });
});
