<?php

use App\Actions\Container\GetProjectAskChat;
use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\StartChat;
use App\Models\User;

describe('asking an agent about a project', function (): void {
    it('starts a chat about the project that only its starter finds on the Ask tab', function (): void {
        $fixture = agentTaskFixture();
        $other = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        $chat = app(StartChat::class)->handle($fixture['owner'], StartChatData::from([
            'agent_public_id' => $fixture['agent']->public_id,
            'body' => 'What is late?',
        ]), $fixture['container']);

        expect($chat->container_id)->toBe($fixture['container']->id)
            ->and(app(GetProjectAskChat::class)->handle($fixture['container'], $fixture['owner'])?->is($chat))->toBeTrue()
            ->and(app(GetProjectAskChat::class)->handle($fixture['container'], $other))->toBeNull();
    });
});
