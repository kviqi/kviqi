<?php

use App\Actions\Conversation\Data\StartChatData;
use App\Actions\Conversation\ListChats;
use App\Actions\Conversation\StartChat;
use App\Enums\ContainerType;
use App\Models\User;

describe('asking an agent about a project', function (): void {
    it('starts a chat about the project that only its starter finds on the Ask tab', function (): void {
        $fixture = agentTaskFixture();
        $fixture['container']->update(['type' => ContainerType::Project]);
        $other = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);

        $chat = app(StartChat::class)->handle($fixture['owner'], StartChatData::from([
            'agent_public_id' => $fixture['agent']->public_id,
            'body' => 'What is late?',
        ]), $fixture['container']);

        expect($chat->container_id)->toBe($fixture['container']->id)
            ->and(app(ListChats::class)->handle($fixture['owner'], $fixture['container'])->pluck('public_id')->all())->toBe([$chat->public_id])
            ->and(app(ListChats::class)->handle($other, $fixture['container']))->toBeEmpty();
    });

    it('lists the starter\'s chats in the project newest first, with their agent and how many tasks each is about', function (): void {
        $fixture = agentTaskFixture();
        $fixture['container']->update(['type' => ContainerType::Project]);
        $older = app(StartChat::class)->handle($fixture['owner'], StartChatData::from([
            'agent_public_id' => $fixture['agent']->public_id,
            'task_public_ids' => [$fixture['task']->public_id],
        ]), $fixture['container']);
        $this->travel(1)->minute();
        $newer = app(StartChat::class)->handle($fixture['owner'], StartChatData::from([
            'agent_public_id' => $fixture['agent']->public_id,
        ]), $fixture['container']);

        $chats = app(ListChats::class)->handle($fixture['owner'], $fixture['container']);

        expect($chats->pluck('public_id')->all())->toBe([$newer->public_id, $older->public_id])
            ->and($chats->pluck('attached_task_count')->all())->toBe([0, 1])
            ->and($chats[1]->container?->public_id)->toBe($fixture['container']->public_id)
            ->and(collect($chats[1]->participants)->pluck('agent_public_id')->filter()->values()->all())->toBe([$fixture['agent']->public_id]);
    });
});
