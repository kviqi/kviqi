<?php

use App\Actions\Agent\DeleteAgent;
use App\Models\AiAgent;
use App\Models\Container;

describe('DeleteAgent action', function (): void {
    it('soft-deletes the agent, keeps its user and removes its container access', function (): void {
        $agent = AiAgent::factory()->create();
        $container = Container::factory()->create(['stack_id' => $agent->stack_id]);
        $container->users()->attach($agent->user_id);

        app(DeleteAgent::class)->handle($agent);

        $this->assertSoftDeleted($agent);
        $this->assertModelExists($agent->user);
        expect($container->users()->where('users.id', $agent->user_id)->exists())->toBeFalse();
    });
});
