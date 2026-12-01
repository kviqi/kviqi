<?php

use App\Models\AiAgent;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

describe('agent picture over the API', function (): void {
    it('lets the owner set and clear their agent\'s picture', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        Sanctum::actingAs($owner, ['*']);

        $this->patchJson(route('api.agents.avatar.update', $agent), ['avatar_emoji' => '🦊'])
            ->assertOk()
            ->assertJsonPath('avatar_emoji', '🦊');
        $this->patchJson(route('api.agents.avatar.update', $agent), ['avatar_emoji' => null])
            ->assertOk()
            ->assertJsonPath('avatar_emoji', null);
    });

    it('rejects text with 422', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        Sanctum::actingAs($owner, ['*']);

        $this->patchJson(route('api.agents.avatar.update', $agent), ['avatar_emoji' => 'fox'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('avatar_emoji');
    });

    it('refuses anyone in the stack but the owner with 403', function (Closure $person): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        Sanctum::actingAs($person($owner), ['*']);

        $this->patchJson(route('api.agents.avatar.update', $agent), ['avatar_emoji' => '🦊'])->assertForbidden();

        expect($agent->user->fresh()->avatar_emoji)->toBeNull();
    })->with([
        'a colleague' => [fn (User $owner): User => User::factory()->create(['stack_id' => $owner->stack_id])],
        'a stack admin' => [fn (User $owner): User => User::factory()->stackAdmin()->create(['stack_id' => $owner->stack_id])],
    ]);

    it('hides an agent in another stack with 404', function (): void {
        $agent = AiAgent::factory()->create();
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $this->patchJson(route('api.agents.avatar.update', $agent), ['avatar_emoji' => '🦊'])->assertNotFound();

        expect($agent->user->fresh()->avatar_emoji)->toBeNull();
    });
});
