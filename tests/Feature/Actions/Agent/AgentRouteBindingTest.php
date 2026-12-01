<?php

use App\Models\AiAgent;
use App\Models\User;

describe('AiAgent route binding', function (): void {
    it('resolves agents in the user\'s stack by public id and hides other stacks', function (): void {
        $member = User::factory()->create();
        $own = AiAgent::factory()->create(['stack_id' => $member->stack_id]);
        $foreign = AiAgent::factory()->create();
        $this->actingAs($member);

        expect((new AiAgent)->resolveRouteBinding($own->public_id)?->id)->toBe($own->id);
        expect((new AiAgent)->resolveRouteBinding($foreign->public_id))->toBeNull();
    });
});
