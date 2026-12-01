<?php

use App\Actions\Agent\ListAgents;
use App\Models\AiAgent;
use App\Models\User;

describe('ListAgents action', function (): void {
    it('shows a member only their own live agents', function (): void {
        $member = User::factory()->create();
        $own = AiAgent::factory()->ownedBy($member)->create();
        $deleted = AiAgent::factory()->ownedBy($member)->create();
        $deleted->delete();
        AiAgent::factory()->create(['stack_id' => $member->stack_id]);
        AiAgent::factory()->create();

        $result = app(ListAgents::class)->handle($member);

        expect($result->pluck('public_id')->all())->toBe([$own->public_id]);
        expect($result->first()->is_own)->toBeTrue();
    });

    it('shows a stack admin every agent in their stack', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $member = User::factory()->create(['stack_id' => $admin->stack_id]);
        $theirs = AiAgent::factory()->ownedBy($member)->create();
        AiAgent::factory()->create();

        $result = app(ListAgents::class)->handle($admin);

        expect($result->pluck('public_id')->all())->toBe([$theirs->public_id]);
        expect($result->first()->is_own)->toBeFalse();
    });

    it('shows a platform admin every agent', function (): void {
        $platformAdmin = User::factory()->admin()->create();
        $agents = AiAgent::factory()->count(2)->create();

        $result = app(ListAgents::class)->handle($platformAdmin);

        expect($result->pluck('public_id')->all())->toContain($agents[0]->public_id, $agents[1]->public_id);
    });
});
